// Player stacks helper: manage per-player per-type stacks and removal

define([], function () {
  return {
    initPlayerStacks: function (self, playerId, types) {
      // initialize stacks for a player if missing
      types.forEach((t) => {
        const key = `player${playerId}_${t}`;
        if (!self.playerTypeStacks[key]) self.playerTypeStacks[key] = [];
      });
    },

    clearPlayerStacks: function (self, playerId) {
      for (let k in self.playerTypeStacks) {
        if (k.indexOf(`player${playerId}_`) === 0)
          delete self.playerTypeStacks[k];
      }
      // clear DOM columns too
      const types = [
        "anchor",
        "hook",
        "cannon",
        "key",
        "chest",
        "map",
        "oracle",
        "sword",
        "mermaid",
        "kraken",
      ];
      types.forEach((t) => {
        const col = document.getElementById(`playertablecard_${playerId}_${t}`);
        if (col) col.innerHTML = "";
      });
    },

    removeFromStack: function (self, playerId, type, type_arg) {
      const key = `player${playerId}_${type}`;
      const arr = self.playerTypeStacks[key];
      if (!arr) return false;
      const idx = arr.indexOf(Number(type_arg));
      if (idx !== -1) arr.splice(idx, 1);
      return true;
    },
  };
});
