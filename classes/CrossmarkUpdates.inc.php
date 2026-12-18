<?php

/**
 * @file plugins/generic/crossmark/classes/CrossmarkUpdates.inc.php
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

class CrossmarkUpdates {

	const TYPES = [
		'addendum', 'clarification', 'correction', 'corrigendum',
		'erratum', 'expression_of_concern', 'new_edition', 'new_version',
		'partial_retraction', 'removal', 'retraction', 'withdrawal',
	];

	const DOI_PATTERN = '/^10\.\d{4,9}\/\S+$/';

	public static function normalise($raw) {
		if (is_string($raw)) {
			$raw = json_decode($raw, true);
		}
		if (!is_array($raw)) return [];

		$result = [];
		foreach ($raw as $row) {
			if (!is_array($row)) continue;
			$type = isset($row['type']) ? trim((string) $row['type']) : '';
			$doi  = isset($row['doi'])  ? self::cleanDoi((string) $row['doi']) : '';
			$date = isset($row['date']) ? trim((string) $row['date']) : '';
			if ($type === '' && $doi === '' && $date === '') continue;
			$result[] = ['type' => $type, 'doi' => $doi, 'date' => $date];
		}
		return $result;
	}

	public static function unique($rows) {
		$result = [];
		foreach ($rows as $row) {
			$key = $row['type'] . '|' . strtolower($row['doi']) . '|' . $row['date'];
			if (!isset($result[$key])) $result[$key] = $row;
		}
		return array_values($result);
	}

	public static function validate($rows) {
		$errors = [];
		foreach (array_values($rows) as $i => $row) {
			if (!in_array($row['type'], self::TYPES, true)) {
				$errors[$i][] = 'plugins.generic.crossmark.updates.error.type';
			}
			if (!preg_match(self::DOI_PATTERN, $row['doi'])) {
				$errors[$i][] = 'plugins.generic.crossmark.updates.error.doi';
			}
			if (!self::isValidDate($row['date'])) {
				$errors[$i][] = 'plugins.generic.crossmark.updates.error.date';
			}
		}
		return $errors;
	}

	public static function errorMessages($raw) {
		if (is_string($raw) && $raw !== '') {
			$raw = json_decode($raw, true) ?? false;
		}
		if ($raw === null || $raw === '') return [];
		if (!is_array($raw) || count(array_filter($raw, 'is_array')) !== count($raw)) {
			return [__('plugins.generic.crossmark.updates.error.format')];
		}

		$messages = [];
		foreach (self::validate(self::normalise($raw)) as $i => $keys) {
			foreach ($keys as $key) {
				$messages[] = __($key, ['row' => $i + 1]);
			}
		}
		return $messages;
	}

	public static function depositable($raw) {
		$rows = self::normalise($raw);
		$errors = self::validate($rows);
		$result = [];
		foreach ($rows as $i => $row) {
			if (!isset($errors[$i])) $result[] = $row;
		}
		return self::unique($result);
	}

	public static function cleanDoi($doi) {
		return preg_replace('#^(https?://(dx\.)?doi\.org/|doi:)#i', '', trim((string) $doi));
	}

	public static function isValidDate($date) {
		if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $date, $m)) return false;
		return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
	}
}
