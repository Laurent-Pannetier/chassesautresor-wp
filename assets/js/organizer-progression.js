(function () {
  "use strict";

  var roots = document.querySelectorAll("[data-organizer-progression]");
  if (!roots.length) {
    return;
  }

  Array.prototype.forEach.call(roots, function (root) {
    var endpoint = root.getAttribute("data-activity-url") || "";
    var nonce = root.getAttribute("data-activity-nonce") || "";
    var errorMessage = root.getAttribute("data-activity-error") || "";
    var requestSerial = 0;

    function load(activity, overrides) {
      if (!activity || !endpoint || !nonce) {
        return;
      }
      var state = {
        filter: activity.getAttribute("data-filter") || "all",
        page: activity.getAttribute("data-page") || "1",
        orderby: activity.getAttribute("data-orderby") || "date",
        order: activity.getAttribute("data-order") || "DESC",
      };
      Object.keys(overrides || {}).forEach(function (key) {
        state[key] = String(overrides[key]);
      });
      var results = activity.querySelector("[data-activity-results]");
      if (!results) {
        return;
      }
      requestSerial += 1;
      var requestId = String(requestSerial);
      activity.setAttribute("data-activity-request", requestId);
      activity.setAttribute("data-loading", "true");
      results.setAttribute("aria-busy", "true");
      window
        .fetch(endpoint, {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
          body: new URLSearchParams({
            action: "cat_organizer_riddle_activity",
            nonce: nonce,
            riddle_id: activity.getAttribute("data-riddle-id") || "0",
            period: activity.getAttribute("data-period") || "total",
            filter: state.filter,
            page: state.page,
            orderby: state.orderby,
            order: state.order,
          }).toString(),
        })
        .then(function (response) {
          return response.json();
        })
        .then(function (payload) {
          if (activity.getAttribute("data-activity-request") !== requestId) {
            return;
          }
          if (!payload || !payload.success || !payload.data) {
            throw new Error("activity_request_failed");
          }
          results.innerHTML = payload.data.html || "";
          activity.setAttribute("data-loaded", "true");
          activity.setAttribute("data-filter", payload.data.filter || "all");
          activity.setAttribute("data-page", String(payload.data.page || 1));
          activity.setAttribute("data-pages", String(payload.data.pages || 1));
          activity.setAttribute("data-orderby", payload.data.orderby || "date");
          activity.setAttribute("data-order", payload.data.order || "DESC");
          var label = activity.querySelector("[data-activity-filter-label]");
          if (label) {
            label.textContent = payload.data.filter_label || "";
          }
          var reset = activity.querySelector("[data-activity-reset]");
          if (reset) {
            reset.hidden = (payload.data.filter || "all") === "all";
          }
          updatePressedFilters(activity);
        })
        .catch(function () {
          if (activity.getAttribute("data-activity-request") !== requestId) {
            return;
          }
          results.textContent = errorMessage;
          results.setAttribute("role", "alert");
        })
        .finally(function () {
          if (activity.getAttribute("data-activity-request") !== requestId) {
            return;
          }
          activity.removeAttribute("data-loading");
          results.removeAttribute("aria-busy");
        });
    }

    function updatePressedFilters(activity) {
      var card = activity.closest(".progression-riddle");
      if (!card) {
        return;
      }
      var active = activity.getAttribute("data-filter") || "all";
      Array.prototype.forEach.call(card.querySelectorAll("[data-activity-filter]"), function (button) {
        button.setAttribute(
          "aria-pressed",
          button.getAttribute("data-activity-filter") === active ? "true" : "false"
        );
      });
    }

    root.addEventListener(
      "toggle",
      function (event) {
        var details = event.target.closest("[data-activity-details]");
        if (!details || !details.open) {
          return;
        }
        var activity = details.querySelector("[data-riddle-activity]");
        if (
          activity
          && !activity.hasAttribute("data-loaded")
          && !activity.hasAttribute("data-loading")
        ) {
          load(activity, { filter: "all", page: 1 });
        }
      },
      true
    );

    root.addEventListener("click", function (event) {
      var filter = event.target.closest("[data-activity-filter]");
      if (filter) {
        var card = filter.closest(".progression-riddle");
        var details = card ? card.querySelector("[data-activity-details]") : null;
        var activity = details ? details.querySelector("[data-riddle-activity]") : null;
        if (details && activity) {
          details.open = true;
          load(activity, {
            filter: filter.getAttribute("data-activity-filter") || "all",
            page: 1,
          });
        }
        return;
      }

      var reset = event.target.closest("[data-activity-reset]");
      if (reset) {
        load(reset.closest("[data-riddle-activity]"), { filter: "all", page: 1 });
        return;
      }

      var page = event.target.closest("[data-activity-page]");
      if (page && !page.disabled) {
        load(page.closest("[data-riddle-activity]"), {
          page: page.getAttribute("data-activity-page") || "1",
        });
        return;
      }

      var sort = event.target.closest("[data-activity-sort]");
      if (sort) {
        var sortableActivity = sort.closest("[data-riddle-activity]");
        if (!sortableActivity) {
          return;
        }
        var column = sort.getAttribute("data-activity-sort") || "date";
        var currentColumn = sortableActivity.getAttribute("data-orderby") || "date";
        var currentOrder = sortableActivity.getAttribute("data-order") || "DESC";
        var nextOrder = currentColumn === column
          ? (currentOrder === "ASC" ? "DESC" : "ASC")
          : (column === "date" ? "DESC" : "ASC");
        load(sortableActivity, { page: 1, orderby: column, order: nextOrder });
      }
    });
  });
})();
