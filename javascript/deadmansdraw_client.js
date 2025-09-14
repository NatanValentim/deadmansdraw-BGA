/* Client-side logic extracted from deadmansdraw.js
   Provides functions that operate on the game instance (this) passed as first arg.
*/

define([
  "dojo",
  "./deadmansdraw_playerStacks",
  "./deadmansdraw_renderer",
  "./deadmansdraw_notifications",
], function (dojo, playerStacks, renderer, notifications) {
  return {
    setup: function (self, gamedatas) {
      console.log("Starting game setup (client module)");

      // Setting up player boards (kept minimal here)
      for (var player_id in gamedatas.players) {
        var player = gamedatas.players[player_id];
      }

      // Carrega cartas na mesa
      try {
        CARDS_ON_TABLE = JSON.parse(CARDS_ON_TABLE.replaceAll("&quot;", '"'));
      } catch (error) {}
      if (
        typeof CARDS_ON_TABLE !== "undefined" &&
        Array.isArray(CARDS_ON_TABLE)
      ) {
        this.renderCardsOnTableFromArray(self);
      }

      // Carrega cartas nas mesas dos jogadores
      try {
        PLAYER_TABLES = JSON.parse(PLAYER_TABLES.replaceAll("&quot;", '"'));
      } catch (error) {}
      if (typeof PLAYER_TABLES !== "undefined" && PLAYER_TABLES) {
        // Ensure playerTypeStacks initialized and columns exist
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
        for (var pid in PLAYER_TABLES) {
          // init stacks once per player
          playerStacks.initPlayerStacks(self, pid, types);

          var cards = PLAYER_TABLES[pid];
          var playerArea = document.getElementById("playertablecard_" + pid);
          if (playerArea && Array.isArray(cards)) {
            // clear columns first
            for (const t of types) {
              const col = document.getElementById(
                `playertablecard_${pid}_${t}`
              );
              if (col) col.innerHTML = "";
            }
            cards.forEach((card) => {
              // playCardOnPlayerTable will insert into stacks
              this.playCardOnPlayerTable(self, pid, card, card.id);
            });
            // After all cards inserted for this player, update overlays for each column
            for (const t of types) {
              renderer.updateColumnDisplay(self, pid, t);
            }
          }
        }
      }

      // Setup game notifications to handle
      self.setupNotifications();

      // Attach click handler to deck so players can click it to draw
      const deckElem = document.getElementById("deck");
      if (deckElem) {
        deckElem.addEventListener("click", function (e) {
          // Only allow draw if current player is active (the button logic also enforces this)
          if (self.isCurrentPlayerActive && self.isCurrentPlayerActive()) {
            self.onDrawCard(self);
          }
        });
      }

      console.log("Ending game setup (client module)");
    },

    playCardOnPlayerTable: function (self, player_id, value, card_id) {
      // Adiciona carta ao DOM e reordena todas as cartas do jogador nas colunas fixas do HTML
      const playerAreaId = "playertablecard_" + player_id;
      const playerArea = document.getElementById(playerAreaId);
      const cardBankOffset = 40;
      if (!playerArea) return;

      // IDs fixos das colunas por tipo
      const typeToId = {
        anchor: `playertablecard_${player_id}_anchor`,
        hook: `playertablecard_${player_id}_hook`,
        cannon: `playertablecard_${player_id}_cannon`,
        key: `playertablecard_${player_id}_key`,
        chest: `playertablecard_${player_id}_chest`,
        map: `playertablecard_${player_id}_map`,
        oracle: `playertablecard_${player_id}_oracle`,
        sword: `playertablecard_${player_id}_sword`,
        mermaid: `playertablecard_${player_id}_mermaid`,
        kraken: `playertablecard_${player_id}_kraken`,
      };

      // Cria o elemento da carta se não existir
      let cardElem = document.getElementById("card_" + card_id);
      if (!cardElem) {
        // Mesmo cálculo de sprite do playCardOnTable
        const typeIndex = self.cardOffsetMap.indexOf(value.type); // 0-based
        const typeArg = Number(value.type_arg);
        let cardIndex;
        if (value.type === "mermaid") {
          cardIndex = typeIndex * 6 + (typeArg - 4);
        } else {
          cardIndex = typeIndex * 6 + (typeArg - 2);
        }
        const col = cardIndex % 10;
        const row = Math.floor(cardIndex / 10);
        const x = col * 11.1111;
        const y = row * 16.6667;
        cardElem = dojo.toDom(
          self.format_block("jstpl_cardontable", {
            card_id: card_id,
            x: x,
            y: y,
          })
        );
      }

      // Atualiza o dataset para facilitar ordenação
      cardElem.dataset.type = value.type;
      cardElem.dataset.type_arg = value.type_arg;

      // Maintain playerTypeStacks: store type_arg descending
      const stackKey = `player${player_id}_${value.type}`;
      const typeArg = Number(value.type_arg);
      if (!self.playerTypeStacks[stackKey])
        self.playerTypeStacks[stackKey] = [];
      // insert and keep descending
      const arr = self.playerTypeStacks[stackKey];
      // duplicates allowed
      arr.push(typeArg);
      arr.sort((a, b) => b - a);

      // Add/move DOM element to column but only render top card
      const colId = typeToId[value.type];
      const col = document.getElementById(colId);
      if (col) {
        if (cardElem.parentNode !== col) col.appendChild(cardElem);
        // update display to show only highest
        renderer.updateColumnDisplay(self, player_id, value.type);
      }

      // Garante que o container tenha position:relative
      playerArea.style.position = "relative";
      playerArea.style.minHeight = cardBankOffset * 6 + self.cardheight + "px";
    },

    onEnteringState: function (self, stateName, args) {
      console.log("Entering state: " + stateName, args);
    },

    renderCardsOnTableFromArray: function (self) {
      // Limpa o container
      dojo.empty("table_pile_container");
      let cardsOnTable =
        typeof CARDS_ON_TABLE !== "undefined" ? CARDS_ON_TABLE : [];
      if (typeof cardsOnTable === "string") {
        try {
          cardsOnTable = JSON.parse(cardsOnTable);
        } catch (e) {
          cardsOnTable = [];
        }
      }
      if (Array.isArray(cardsOnTable)) {
        cardsOnTable.forEach((card) => {
          this.playCardOnTable(self, card.player_id || null, card, card.id);
        });
      }
    },

    onLeavingState: function (self, stateName) {
      console.log("Leaving state: " + stateName);

      switch (stateName) {
        case "dummmy":
          break;
      }
    },

    onUpdateActionButtons: function (self, stateName) {
      console.log("onUpdateActionButtons: " + stateName);
      // Manage action buttons normally
      if (self.isCurrentPlayerActive()) {
        switch (stateName) {
          case "playerTurn":
            self.addActionButton("actPlayCard-btn", _("Draw a card"), () =>
              self.bgaPerformAction("actDrawCard")
            );
            self.addActionButton(
              "actPass-btn",
              _("Pass"),
              () => {
                this.restore_deck_visuals(self);
                self.bgaPerformAction("actPass");
              },
              null,
              null,
              "gray"
            );
            break;
        }
      }

      // Highlight deck when current player can draw: add/remove CSS class
      const deckElem = document.getElementById("deck");
      if (deckElem) {
        // The draw action is available if the current player is active and stateName is playerTurn
        if (
          self.isCurrentPlayerActive &&
          self.isCurrentPlayerActive() &&
          stateName === "playerTurn"
        ) {
          deckElem.classList.add("deck-clickable");
        } else {
          deckElem.classList.remove("deck-clickable");
        }
      }
    },

    onDrawCard: function (self) {
      console.log("onDrawCard");
      return self
        .bgaPerformAction("actDrawCard")
        .then((res) => console.log("onDrawCard done!", res));
    },

    onCardClick: function (self, card_id) {
      console.log("onCardClick", card_id);
      return self.bgaPerformAction("actPlayCard", { card_id });
    },

    playCardOnTable: function (self, player_id, value, card_id) {
      const typeIndex = self.cardOffsetMap.indexOf(value.type); // 0-based
      const typeArg = Number(value.type_arg);

      let cardIndex;
      if (value.type === "mermaid") {
        cardIndex = typeIndex * 6 + (typeArg - 4);
      } else {
        cardIndex = typeIndex * 6 + (typeArg - 2);
      }

      const col = cardIndex % 10;
      const row = Math.floor(cardIndex / 10);

      const x = col * 11.1111;
      const y = row * 16.6667;

      dojo.place(
        self.format_block("jstpl_cardontable", {
          card_id: card_id,
          x: x,
          y: y,
        }),
        "table_pile_container"
      );
    },

    setupNotifications: function (self) {
      console.log("notifications subscriptions setup (client)");

      dojo.subscribe("drawCard", self, "notify_drawCard");
      dojo.subscribe("oracleReveal", self, "notify_oracleReveal");
      dojo.subscribe("playerBust", self, "notify_playerBust");
      dojo.subscribe(
        "cardsDiscardedAfterBust",
        self,
        "notify_cardsDiscardedAfterBust"
      );
      dojo.subscribe("cardPlayed", self, "notify_cardPlayed");

      // ensure bust animated for 2s before processing discard
      self.notifqueue.setSynchronous("playerBust", 2000);
    },

    notify_cardPlayed: function (self, notif) {
      if (!notif.args || !notif.args.cards_taken || !notif.args.player_id)
        return;
      const playerId = notif.args.player_id;
      notif.args.cards_taken.forEach((card) => {
        const cardElem = document.getElementById("card_" + card.id);
        if (cardElem) {
          cardElem.parentNode && cardElem.parentNode.removeChild(cardElem);
        }
      });
      if (notif.args.player_table && Array.isArray(notif.args.player_table)) {
        const typeList = [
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
        // Clear client-side stacks for this player to avoid stale data
        playerStacks.clearPlayerStacks(self, playerId);
        // Clear DOM columns too
        typeList.forEach((type) => {
          const col = document.getElementById(
            `playertablecard_${playerId}_${type}`
          );
          if (col) col.innerHTML = "";
        });
        notif.args.player_table.forEach((card) => {
          this.playCardOnPlayerTable(self, playerId, card, card.id);
        });
        // Ensure columns display and overlays are refreshed for this player
        for (const t of typeList) {
          renderer.updateColumnDisplay(self, playerId, t);
        }
      }

      // restore deck visuals in case oracle peek was active
      const deckElem = document.getElementById("deck");
      if (deckElem) {
        deckElem.style.backgroundPosition = "";
        deckElem.style.border = "";
      }
    },

    notify_playerBust: function (self, notif) {
      console.log("Player busted!", notif);
      self.showMessage(_("Busted! All cards will be discarded..."), "info");

      if (
        notif.args &&
        notif.args.cards_busted &&
        notif.args.cards_busted.length > 0
      ) {
        const typeCount = {};
        notif.args.cards_busted.forEach((card) => {
          if (!typeCount[card.type]) typeCount[card.type] = [];
          typeCount[card.type].push(card.id);
        });
        let bustType = null;
        for (let type in typeCount) {
          if (typeCount[type].length > 1) {
            bustType = type;
            break;
          }
        }
        if (bustType) {
          typeCount[bustType].forEach((card_id) => {
            const el = document.getElementById("card_" + card_id);
            if (el) el.classList.add("bust-highlight");
          });
        }
      }
    },

    notify_cardsDiscardedAfterBust: function (self, notif) {
      console.log("Cards discarded after bust", notif);
      this.update_cards_piles(self, notif);
      dojo.empty("table_pile_container");
    },

    notify_drawCard: function (self, notif) {
      console.log(
        `Card received: ${notif.args.value.type}-${notif.args.value.type_arg}`,
        notif
      );

      // If the draw included revealed_discard (Map effect), and it's for the current player,
      // show a choice overlay so the player can pick one of the revealed discard cards.
      if (
        notif.args.revealed_discard &&
        Array.isArray(notif.args.revealed_discard) &&
        notif.args.player_id == self.getActivePlayerId()
      ) {
        // Render the drawn card on table as usual
        this.playCardOnTable(
          self,
          notif.args.player_id,
          notif.args.value,
          notif.args.value.id
        );
        // show choice UI
        this.showRevealedDiscardChoice(self, notif.args.revealed_discard);
      } else {
        this.playCardOnTable(
          self,
          notif.args.player_id,
          notif.args.value,
          notif.args.value.id
        );
      }

      // restore deck visuals to default after a draw (reset any oracle peek)
      this.restore_deck_visuals(self);
      this.update_cards_piles(self, notif);
    },

    restore_deck_visuals: function (self) {
      // TODO: resolve anchoor visual for other players
      // restore deck visuals to default after a draw (reset any oracle peek)
      const deckElem = document.getElementById("deck");
      if (deckElem) {
        deckElem.style.backgroundPosition = "";
        deckElem.classList.remove("card-face");
        deckElem.classList.add("card-back");
        deckElem.style.border = "";
      }
    },

    notify_oracleReveal: function (self, notif) {
      console.log(
        `Card reveiled: ${notif.args.top_card.type}-${notif.args.top_card.type_arg}`,
        notif
      );

      // Display the top card artwork on the deck and set a green border for peek
      if (!notif.args || !notif.args.top_card) return;
      const top = notif.args.top_card;
      const deckElem = document.getElementById("deck");
      if (!deckElem) return;

      const localCard = this.calculateLocalSpritePosition(self, top);

      deckElem.style.backgroundPosition = `${localCard.x}% ${localCard.y}%`;
      deckElem.classList.add("card-face");
      deckElem.classList.remove("card-back");
      // green border to indicate oracle peek
      deckElem.style.border = "3px solid #2ecc71";
    },

    // Render a simple overlay allowing the active player to choose one of revealed discard cards
    showRevealedDiscardChoice: function (self, revealed) {
      // create overlay container
      let overlay = document.getElementById("revealed-discard-overlay");
      if (!overlay) {
        overlay = document.createElement("div");
        overlay.id = "revealed-discard-overlay";
        overlay.style.position = "fixed";
        overlay.style.left = "50%";
        overlay.style.top = "20%";
        overlay.style.transform = "translateX(-50%)";
        overlay.style.background = "rgba(255,255,255,0.98)";
        overlay.style.border = "2px solid #333";
        overlay.style.padding = "12px";
        overlay.style.zIndex = 99999;
        overlay.style.display = "flex";
        overlay.style.gap = "8px";
        overlay.style.borderRadius = "6px";
        document.body.appendChild(overlay);
      }
      overlay.innerHTML = "";

      const info = document.createElement("div");
      info.textContent = _(
        "Choose a card from discard to place in your play area"
      );
      info.style.flexBasis = "100%";
      info.style.width = "100%";
      info.style.marginBottom = "6px";
      overlay.appendChild(info);

      revealed.forEach((card) => {
        // create a button that contains the card image (sprite) and a label
        const btn = document.createElement("button");
        btn.style.minWidth = "96px";
        btn.style.padding = "6px";
        btn.style.borderRadius = "6px";
        btn.style.display = "flex";
        btn.style.flexDirection = "column";
        btn.style.alignItems = "center";
        btn.style.gap = "6px";

        // card artwork div
        const art = document.createElement("div");
        art.className = "card card-face";
        art.style.width = "150px";
        art.style.height = "208px";
        art.style.backgroundRepeat = "no-repeat";

        // Use server-provided x/y if present, otherwise compute like playCardOnTable
        if (typeof card.x !== "undefined" && typeof card.y !== "undefined") {
          art.style.backgroundPosition = `${card.x}% ${card.y}%`;
        } else {
          // compute local sprite coords
          const localCard = this.calculateLocalSpritePosition(self, card);
          art.style.backgroundPosition = `${localCard.x}% ${localCard.y}%`;
        }

        btn.appendChild(art);

        btn.addEventListener("click", function () {
          // send action to server
          self.bgaPerformAction("actChooseDiscardCard", { card_id: card.id });
          // remove overlay
          overlay.parentNode && overlay.parentNode.removeChild(overlay);
        });
        overlay.appendChild(btn);
      });
    },

    calculateLocalSpritePosition: function (self, card) {
      const suits = [
        "anchor",
        "cannon",
        "key",
        "chest",
        "hook",
        "kraken",
        "oracle",
        "map",
        "sword",
        "mermaid",
      ];
      const typeIndex = suits.indexOf(card.type);
      const typeArg = Number(card.type_arg);
      let cardIndex;
      if (card.type === "mermaid") {
        cardIndex = typeIndex * 6 + (typeArg - 4);
      } else {
        cardIndex = typeIndex * 6 + (typeArg - 2);
      }
      const col = cardIndex % 10;
      const row = Math.floor(cardIndex / 10);
      const x = col * 11.1111;
      const y = row * 16.6667;

      return { x, y };
    },

    update_cards_piles: function (self, notif) {
      console.log("Updating card piles", notif);
      if (typeof notif.args.deck_count !== "undefined") {
        var deckSpans = document.querySelectorAll("#deck_container span");
        deckSpans.forEach(function (span) {
          if (span.textContent.trim().startsWith("Deck")) {
            span.textContent = `Deck (${notif.args.deck_count})`;
          }
        });
      }
      if (typeof notif.args.discard_count !== "undefined") {
        var discardSpans = document.querySelectorAll("#deck_container span");
        discardSpans.forEach(function (span) {
          if (span.textContent.trim().startsWith("Discard")) {
            span.textContent = `Discard (${notif.args.discard_count})`;
          }
        });
      }
    },
  };
});
