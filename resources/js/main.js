/**
 * @file plugins/generic/crossmark/resources/js/main.js
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

import CrossmarkUpdatesTab from "./Components/CrossmarkUpdatesTab.vue";

pkp.registry.registerComponent("CrossmarkUpdatesTab", CrossmarkUpdatesTab);

pkp.registry.storeExtend("workflow", (piniaContext) => {
  const workflowStore = piniaContext.store;
  const { useLocalize } = pkp.modules.useLocalize;
  const { t } = useLocalize();

  workflowStore.extender.extendFn("getMenuItems", (menuItems, args) =>
    menuItems.map((menuItem) => {
      if (
        args?.dashboardPage !== "editorialDashboard" ||
        menuItem.key !== "publication" ||
        !menuItem.items
      ) {
        return menuItem;
      }
      return {
        ...menuItem,
        items: [
          ...menuItem.items,
          {
            key: "publication_crossmark",
            label: t("plugins.generic.crossmark.updates.tabLabel"),
            state: {
              primaryMenuItem: "publication",
              secondaryMenuItem: "crossmark",
              title: t("plugins.generic.crossmark.updates.tabLabel"),
            },
          },
        ],
      };
    }),
  );

  workflowStore.extender.extendFn("getPrimaryItems", (primaryItems, args) => {
    if (
      args?.selectedMenuState?.primaryMenuItem === "publication" &&
      args?.selectedMenuState?.secondaryMenuItem === "crossmark" &&
      args?.submission &&
      args?.selectedPublication
    ) {
      return [
        {
          component: "CrossmarkUpdatesTab",
          props: {
            submission: args.submission,
            publication: args.selectedPublication,
          },
        },
      ];
    }
    return primaryItems;
  });
});
