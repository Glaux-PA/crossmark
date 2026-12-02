<?php

/**
 * @file plugins/generic/crossmark/classes/CrossmarkXml.php
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace APP\plugins\generic\crossmark\classes;

use DOMDocument;
use DOMElement;
use DOMXPath;

class CrossmarkXml
{
    public const NS_FUNDREF = 'http://www.crossref.org/fundref.xsd';
    public const NS_ACCESS = 'http://www.crossref.org/AccessIndicators.xsd';
    public const NS_CLINICALTRIALS = 'http://www.crossref.org/clinicaltrials.xsd';
    public const NS_RELATIONS = 'http://www.crossref.org/relations.xsd';

    protected const FOLLOWING_ELEMENTS = ['archive_locations', 'scn_policies', 'version_info', 'doi_data', 'citation_list', 'component_list'];

    public static function apply(DOMDocument $doc, string $policyDoi, string $domain, callable $updatesForDoi): int
    {
        if ($policyDoi === '' || !$doc->documentElement) {
            return 0;
        }

        $ns = $doc->documentElement->namespaceURI;
        if (!$ns) {
            return 0;
        }

        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('cr', $ns);

        // Per the Crossref schema, crossmark must appear before archive_locations and doi_data.
        // FundRef and AccessIndicators program elements must be inside crossmark/custom_metadata.
        $count = 0;
        foreach ($xpath->query('//cr:journal_article') as $journalArticle) {
            if ($xpath->query('cr:crossmark', $journalArticle)->length > 0) {
                continue;
            }

            [$programs, $anchor] = self::findProgramsAndAnchor($journalArticle, $ns);
            if (!$anchor) {
                continue;
            }

            $crossmark = $doc->createElementNS($ns, 'crossmark');
            $crossmark->appendChild($doc->createElementNS($ns, 'crossmark_version', '2'));
            $crossmark->appendChild(self::textElement($doc, $ns, 'crossmark_policy', $policyDoi));

            if ($domain !== '') {
                $domains = $doc->createElementNS($ns, 'crossmark_domains');
                $domainEl = $doc->createElementNS($ns, 'crossmark_domain');
                $domainEl->appendChild(self::textElement($doc, $ns, 'domain', $domain));
                $domains->appendChild($domainEl);
                $crossmark->appendChild($domains);
                // Domain exclusivity is not configurable; deposited as false.
                $crossmark->appendChild($doc->createElementNS($ns, 'crossmark_domain_exclusive', 'false'));
            }

            $doiNodes = $xpath->query('cr:doi_data/cr:doi', $journalArticle);
            $articleDoi = $doiNodes->length ? trim($doiNodes->item(0)->nodeValue) : '';
            $updates = $articleDoi !== '' ? $updatesForDoi($articleDoi) : [];
            if ($updates) {
                $updatesEl = $doc->createElementNS($ns, 'updates');
                foreach ($updates as $u) {
                    $updateEl = self::textElement($doc, $ns, 'update', $u['doi']);
                    $updateEl->setAttribute('type', $u['type']);
                    $updateEl->setAttribute('date', $u['date']);
                    $updatesEl->appendChild($updateEl);
                }
                $crossmark->appendChild($updatesEl);
            }

            if ($programs) {
                $customMetadata = $doc->createElementNS($ns, 'custom_metadata');
                foreach ($programs as $program) {
                    $journalArticle->removeChild($program);
                    $customMetadata->appendChild($program);
                }
                $crossmark->appendChild($customMetadata);
            }

            $journalArticle->insertBefore($crossmark, $anchor);
            $count++;
        }

        return $count;
    }

    protected static function findProgramsAndAnchor(DOMElement $journalArticle, string $ns): array
    {
        $programs = [];
        $anchor = null;
        foreach ($journalArticle->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            $local = $child->localName;
            $childNs = $child->namespaceURI;

            if ($local === 'program' && in_array($childNs, [self::NS_FUNDREF, self::NS_ACCESS, self::NS_CLINICALTRIALS], true)) {
                $programs[] = $child;
                continue;
            }
            if ($anchor === null && (
                ($local === 'program' && $childNs === self::NS_RELATIONS)
                || ($childNs === $ns && in_array($local, self::FOLLOWING_ELEMENTS, true))
            )) {
                $anchor = $child;
            }
        }
        return [$programs, $anchor];
    }

    protected static function textElement(DOMDocument $doc, string $ns, string $name, string $value): DOMElement
    {
        $el = $doc->createElementNS($ns, $name);
        $el->appendChild($doc->createTextNode($value));
        return $el;
    }
}
