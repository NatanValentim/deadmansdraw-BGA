/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * deadMansDraw implementation : © <Your name here> <Your email address here>
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * deadmansdraw.js
 *
 * deadMansDraw user interface script
 *
 * In this file, you are describing the logic of your user interface, in Javascript language.
 *
 */

define([
  "dojo",
  "dojo/_base/declare",
  "ebg/core/gamegui",
  "ebg/counter",
  "./javascript/deadmansdraw_playerStacks",
  "./javascript/deadmansdraw_renderer",
  "./javascript/deadmansdraw_notifications",
  "./javascript/deadmansdraw_client",
], function (
  dojo,
  declare,
  ebg_gamegui,
  ebg_counter,
  playerStacks,
  renderer,
  notifications,
  client
) {
  return declare("bgagame.deadmansdraw", ebg.core.gamegui, {
    constructor: function () {
      console.log("deadmansdraw constructor");

      // Minimal instance state kept here; full logic lives in javascript/* modules
      this.cardwidth = 150;
      this.cardheight = 209.5;

      this.cardOffset = 6;
      this.specialOffset = 2;
      this.cardOffsetMap = [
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
        "back",
      ];

      // playerTypeStacks: stores for each player+type an array of type_arg in DESC order
      // key format: `player${playerId}_${type}` => [9,7,4]
      this.playerTypeStacks = {};
    },

    // Delegate the large implementations to the client module in javascript/
    setup: function (gamedatas) {
      return client.setup(this, gamedatas);
    },

    playCardOnPlayerTable: function (player_id, value, card_id) {
      return client.playCardOnPlayerTable(this, player_id, value, card_id);
    },

    updateColumnDisplay: function (player_id, type) {
      return renderer.updateColumnDisplay(this, player_id, type);
    },

    clearPlayerStacks: function (player_id) {
      return playerStacks.clearPlayerStacks(this, player_id);
    },

    removeCardFromStacks: function (player_id, type, type_arg) {
      playerStacks.removeFromStack(this, player_id, type, type_arg);
      return this.updateColumnDisplay(player_id, type);
    },

    ///////////////////////////////////////////////////
    //// Game & client states

    onEnteringState: function (stateName, args) {
      return client.onEnteringState(this, stateName, args);
    },

    renderCardsOnTableFromArray: function () {
      return client.renderCardsOnTableFromArray(this);
    },

    onLeavingState: function (stateName) {
      return client.onLeavingState(this, stateName);
    },

    onUpdateActionButtons: function (stateName) {
      return client.onUpdateActionButtons(this, stateName);
    },

    ///////////////////////////////////////////////////
    //// Player's action

    onDrawCard: function () {
      return client.onDrawCard(this);
    },

    onCardClick: function (card_id) {
      return client.onCardClick(this, card_id);
    },

    playCardOnTable: function (player_id, value, card_id) {
      return client.playCardOnTable(this, player_id, value, card_id);
    },

    ///////////////////////////////////////////////////
    //// Reaction to cometD notifications

    setupNotifications: function () {
      return client.setupNotifications(this);
    },

    notify_cardPlayed: function (notif) {
      return client.notify_cardPlayed(this, notif);
    },

    notify_oracleReveal: function (notif) {
      return client.notify_oracleReveal(this, notif);
    },

    notify_playerBust: function (notif) {
      return client.notify_playerBust(this, notif);
    },

    notify_cardsDiscardedAfterBust: function (notif) {
      return client.notify_cardsDiscardedAfterBust(this, notif);
    },

    notify_drawCard: function (notif) {
      return client.notify_drawCard(this, notif);
    },

    update_cards_piles: function (notif) {
      return client.update_cards_piles(this, notif);
    },
  });
});
