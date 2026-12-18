# crossmark
#### Crossmark Plugin for OJS

Crossmark is a Crossref service that tells readers whether an article is still current or has been corrected, retracted or otherwise updated since it was published. Readers click the Crossmark button on the article page and Crossref shows them the current status of the article.

* [Crossmark](https://www.crossref.org/services/crossmark/)
* [Participating in Crossmark](https://www.crossref.org/documentation/crossmark/participating-in-crossmark/)


## Features:
* Crossmark button on the article page, using the official Crossref widget.
* **Crossmark** tab in the editorial workflow to record which works a notice (correction, retraction, expression of concern...) updates.
* Crossmark data in the Crossref DOI deposit.
* Warning when Crossref holds updates for the DOI that are not in OJS, with an option to import them.
* Public list of updates on the journal's policy page (optional).

## Before you start
* The journal needs a page with its policy on corrections and retractions, with its own DOI registered with Crossref: the **Policy DOI**.
* The Crossref plugin must be enabled and configured.

## Installation
1. Download the `.tar.gz` for your OJS version from the [releases](https://github.com/Glaux-PA/crossmark/releases) page.
2. Upload it in *Settings > Website > Plugins > Upload a New Plugin*.
3. Enable it in *Generic Plugins*.

To upgrade, use **Upgrade Plugin** in the same list. Your data is kept.

| OJS | Branch | Release |
|---|---|---|
| 3.5 | `stable-3_5_0` | 2.0.0.0 |
| 3.4 | `stable-3_4_0` | 1.2.0.0 |
| 3.3 | `stable-3_3_0` | 1.1.0.0 |

## Settings
In *Generic Plugins > Crossmark > Settings*:
* **Policy DOI**: required. Without it, the plugin does nothing.
* **Button position**: below the title (default, recommended by Crossref), next to the DOI, in the sidebar or in the main column.
* **Domain**: the domain of the journal website, e.g. `journal.example.org`.
* **Policy page path**: if set, the list of updates is added to the end of that page. It can be a custom page (*Website > Setup > Navigation*) or a Static Pages page.
* **Redeposit**: DOIs that are already registered only carry the Crossmark data once they are deposited again. Do it after enabling the plugin and whenever you change the policy DOI or the domain. On OJS 3.4 and 3.5, a checkbox marks them as needing an update.

## Usage
1. Publish the correction, retraction, etc. as a submission of its own: the **notice**.
2. In the notice, go to **Publication > Crossmark**.
3. Press **Add update** for each affected work: type, DOI and date.
4. Press **Save**.
5. Deposit the notice's DOI as usual. The Crossmark button of the affected works will show the update.

The tab is shown to journal managers and to the editors assigned to the submission. It also works on notices that are already published; on OJS 3.4 and 3.5, changing their updates marks the DOI as needing an update.

![Crossmark button in the article page](img/button.png)

The plugin does not add the button to PDF files. Add it when typesetting, linked to `https://crossmark.crossref.org/dialog/?doi=<DOI>&domain=pdf`.

## Privacy
The Crossmark button loads its script from Crossref, so readers' browsers connect to Crossref on article pages. The Crossmark tab also checks the DOI with the Crossref API from the editor's browser.

## Development (OJS 3.5)
The tab is a Vue component in `resources/js`. To build it:

```bash
npm install
npm run build
```

The built files are included, so this is not needed to install the plugin.

## Author

<a href="https://glaux.es"><img src="img/glaux.svg" alt="Glaux Publicaciones Académicas" width="150"></a>

Developed by [Glaux Publicaciones Académicas, S.L.](https://glaux.es)  
Contact: info@glaux.es

## License

Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.  
This plugin is distributed under the GNU GPL v3. For full terms see the file [LICENSE](LICENSE).
