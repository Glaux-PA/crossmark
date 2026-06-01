# Crossmark Plugin for OJS 3.3

Adds the Crossmark button to article pages and manages the `<crossmark>` block in Crossref deposit XML.

---

## Before you start

Crossref requires the journal to have a policy page published on its website explaining how it handles corrections, retractions and withdrawals. That page must have its own DOI registered with Crossref. If it does not exist yet, create it, publish it and register it with Crossref before activating the plugin. The DOI assigned to it is what you enter in the plugin settings as the Policy DOI.

More information: crossref.org/documentation/crossmark/participating-in-crossmark/

The **Crossref Export/Registration** plugin must be installed and configured.

---

## Installation

1. Place the `crossmark` folder inside `plugins/generic/` on your OJS server.
2. Go to **Website &gt; Plugins &gt; Installed Plugins &gt; Generic Plugins** and enable **Crossmark**.

---

## Setup

Enable the plugin under **Website**, **Plugins**, **Installed Plugins, Generic Plugins** and open its **Settings**.

![Settings form](img/settings.png)

- **Policy DOI** - the DOI Crossref assigns to the journal's Crossmark policy document.
- **Domain** - the journal domain as registered in Crossref (e.g. `myjournal.example.org`).

---

## Crossmark button

Once active and the policy DOI is set, the button appears automatically on all articles that have a DOI assigned.

![Crossmark button on article page](img/button.png)

---

## Recording corrections and retractions

In the editorial workflow for any article, go to the **Publication** tab and then **Crossmark**. Add one row for each previously published article that this publication affects.

![Crossmark tab with updates](img/tab.png)

Changes are deposited to Crossref on the next submission through the Crossref Export plugin, not automatically.

If the journal already had Crossmark data registered in Crossref for an article before installing the plugin, a warning will appear when opening the tab with an option to import that data before saving.

---

## Compatibility

OJS 3.3.x.

---

## Author

<a href="https://glaux.es"><img src="img/glaux.svg" alt="Glaux Publicaciones Académicas" width="150"></a>

Developed by [Glaux Publicaciones Académicas, S.L.](https://glaux.es)  
Contact: info@glaux.es

---

## License

Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.  
Distributed under the GNU GPL v3. For full terms see the file LICENSE.
