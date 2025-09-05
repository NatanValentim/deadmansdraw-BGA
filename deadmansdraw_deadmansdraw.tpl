{OVERALL_GAME_HEADER}

<!-- 
--------
-- BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
-- deadMansDraw implementation : © <Your name here> <Your email address here>
-- 
-- This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
-- See http://en.boardgamearena.com/#!doc/Studio for more information.
-------

    deadmansdraw_deadmansdraw.tpl
    
    This is the HTML template of your game.
    
    Everything you are writing in this file will be displayed in the HTML page of your game user interface,
    in the "main game zone" of the screen.
    
    You can use in this template:
    _ variables, with the format {MY_VARIABLE_ELEMENT}.
    _ HTML block, with the BEGIN/END format
    
    See your "view" PHP file to check how to set variables and control blocks
    
    Please REMOVE this comment before publishing your game on BGA
-->

<div id="playertables">
  <!-- BEGIN table -->
  <div class="whiteblock">
    <div id="card_container">
      <div id="deck_container" class="card_container">
        <div
          style="
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: flex-end;
          "
        >
          <div
            style="
              display: flex;
              flex-direction: column;
              align-items: center;
              width: 50%;
            "
          >
            <span style="font-weight: bold; margin-bottom: 4px"
              >Deck ({DECK_COUNT})</span
            >
            <div id="deck" class="card card-back tabledeck"></div>
          </div>
          <div
            style="
              display: flex;
              flex-direction: column;
              align-items: center;
              width: 50%;
            "
          >
            <span style="font-weight: bold; margin-bottom: 4px"
              >Discard ({DISCARD_COUNT})</span
            >
            <div id="discard" class="card card-back tabledeck discard"></div>
          </div>
        </div>
      </div>
      <div id="table_pile_container" class="pile_container"></div>
    </div>
  </div>
  <!-- END table -->

  <!-- BEGIN player -->
  <div class="whiteblock playerarea">
    <div class="playertablename" style="color: #{PLAYER_COLOR}">
      {PLAYER_NAME}
    </div>
    <div class="playertablecard" id="playertablecard_{PLAYER_ID}">
      <div class="playertablecard-row">
        <div
          class="playertablecard-typecol typecol-anchor"
          data-type="anchor"
          id="playertablecard_{PLAYER_ID}_anchor"
        ></div>
        <div
          class="playertablecard-typecol typecol-hook"
          data-type="hook"
          id="playertablecard_{PLAYER_ID}_hook"
        ></div>
        <div
          class="playertablecard-typecol typecol-cannon"
          data-type="cannon"
          id="playertablecard_{PLAYER_ID}_cannon"
        ></div>
        <div
          class="playertablecard-typecol typecol-key"
          data-type="key"
          id="playertablecard_{PLAYER_ID}_key"
        ></div>
        <div
          class="playertablecard-typecol typecol-chest"
          data-type="chest"
          id="playertablecard_{PLAYER_ID}_chest"
        ></div>
      </div>
      <div class="playertablecard-row">
        <div
          class="playertablecard-typecol typecol-map"
          data-type="map"
          id="playertablecard_{PLAYER_ID}_map"
        ></div>
        <div
          class="playertablecard-typecol typecol-oracle"
          data-type="oracle"
          id="playertablecard_{PLAYER_ID}_oracle"
        ></div>
        <div
          class="playertablecard-typecol typecol-sword"
          data-type="sword"
          id="playertablecard_{PLAYER_ID}_sword"
        ></div>
        <div
          class="playertablecard-typecol typecol-mermaid"
          data-type="mermaid"
          id="playertablecard_{PLAYER_ID}_mermaid"
        ></div>
        <div
          class="playertablecard-typecol typecol-kraken"
          data-type="kraken"
          id="playertablecard_{PLAYER_ID}_kraken"
        ></div>
      </div>
    </div>
  </div>
  <!-- END player -->
</div>

<script type="text/javascript">
  // Javascript HTML templates

  var jstpl_cardontable =
    '<div class="card card-face" id="card_${card_id}" style="background-position: ${x}% ${y}%;"></div>';
</script>

<script type="text/javascript">
  // Javascript HTML templates

  var CARDS_ON_TABLE = "{CARDS_ON_TABLE_JSON}";
  var PLAYER_TABLES = "{PLAYER_TABLES_JSON}";
</script>

{OVERALL_GAME_FOOTER}
