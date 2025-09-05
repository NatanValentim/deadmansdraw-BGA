// Renderer helper: update column display showing only top card and arranging overlays

define([], function () {
  return {
    updateColumnDisplay: function (self, player_id, type) {
      const key = `player${player_id}_${type}`;
      const stack = self.playerTypeStacks[key] || [];
      const col = document.getElementById(
        `playertablecard_${player_id}_${type}`
      );
      if (!col) return;

      // find all card elements in this column and hide those that are not top
      const cards = Array.from(col.querySelectorAll('[id^="card_"]'));
      if (cards.length === 0) return;

      // Determine top value from stack array (already maintained descending)
      const top = stack.length > 0 ? stack[0] : null;

      cards.forEach((el) => {
        const elType = el.dataset.type;
        const elArg = Number(el.dataset.type_arg);
        if (top !== null && elType === type && elArg === top) {
          el.style.display = "block";
          el.style.zIndex = 1000; // ensure on top
        } else {
          el.style.display = "none";
          el.style.zIndex = 1;
        }
      });

      // Show overlay with the stack values starting from the 2nd element (omit top)
      let overlay = col.querySelector(".type-stack-overlay");
      // displayStack holds values from index 1 onward
      const displayStack = stack.slice(1);

      if (displayStack.length === 0) {
        // nothing to show -> remove overlay if present
        if (overlay) overlay.parentNode.removeChild(overlay);
        return;
      }

      if (!overlay) {
        overlay = document.createElement("div");
        overlay.className = "type-stack-overlay";
        col.appendChild(overlay);
      }
      // clear existing and add each number as its own block (vertical stacked) starting from 2nd
      overlay.innerHTML = "";
      displayStack.forEach((n) => {
        const span = document.createElement("div");
        span.className = "type-stack-num";
        span.textContent = n;
        overlay.appendChild(span);
      });
    },
  };
});
