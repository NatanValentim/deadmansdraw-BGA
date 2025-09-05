<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * deadMansDraw implementation : © <Your name here> <Your email address here>
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * deadmansdraw.view.php
 *
 * This is your "view" file.
 *
 * The method "build_page" below is called each time the game interface is displayed to a player, ie:
 * _ when the game starts
 * _ when a player refreshes the game page (F5)
 *
 * "build_page" method allows you to dynamically modify the HTML generated for the game interface. In
 * particular, you can set here the values of variables elements defined in deadmansdraw_deadmansdraw.tpl (elements
 * like {MY_VARIABLE_ELEMENT}), and insert HTML block elements (also defined in your HTML template file)
 *
 * Note: if the HTML of your game interface is always the same, you don't have to place anything here.
 *
 */

require_once( APP_BASE_PATH."view/common/game.view.php" );

/**
 * @property deadMansDraw $game
 */
class view_deadmansdraw_deadmansdraw extends game_view
{
    /**
     * Returns the game name. Do not modify.
     */
    protected function getGameName()
    {
        // Used for translations and stuff. Please do not modify.
        return "deadmansdraw";
    }

    /**
     * Main view function.
     */
    public function build_page($viewArgs)
    {
        // Carrega os jogadores corretamente
        $players = $this->game->loadPlayersBasicInfos();
        $template = self::getGameName() . "_" . self::getGameName();

        $this->page->begin_block($template, "player");
        foreach ($players as $player_id => $info) {
            $this->page->insert_block("player", array(
                "PLAYER_ID" => $player_id,
                "PLAYER_NAME" => $players[$player_id]['player_name'],
                "PLAYER_COLOR" => $players[$player_id]['player_color']
            ));
        }

        // Conta as cartas no deck e no descarte
        $deck_count = $this->game->cards->countCardInLocation('deck');
        $discard_count = $this->game->cards->countCardInLocation('discard');
        $this->update_cards_piles($deck_count, $discard_count);

        // Recupera todas as cartas na mesa (cardsontable)
        $cards_on_table = $this->game->cards->getCardsInLocation('cardsontable');
        $this->tpl['CARDS_ON_TABLE_JSON'] = json_encode(array_values($cards_on_table));

        // Recupera todas as cartas nas mesas dos jogadores (playertable)
        $player_tables = [];
        foreach ($players as $player_id => $info) {
            $player_tables[$player_id] = array_values($this->game->cards->getCardsInLocation('playertable', $player_id));
        }
        $this->tpl['PLAYER_TABLES_JSON'] = json_encode($player_tables);
    }

    /**
     * Atualiza as pilhas de deck e descarte após um draw
     * Chame este método após o jogador comprar uma carta
     */
    public function on_player_draw_card()
    {
        $deck_count = $this->game->cards->countCardInLocation('deck');
        $discard_count = $this->game->cards->countCardInLocation('discard');
        $this->update_cards_piles($deck_count, $discard_count);
    }

    public function on_player_bust()
    {
        $deck_count = $this->game->cards->countCardInLocation('deck');
        $discard_count = $this->game->cards->countCardInLocation('discard');
        $this->update_cards_piles($deck_count, $discard_count);
    }

    public function update_cards_piles($deck_count, $discard_count)
    {
        // Update the deck and discard counts in the template
        $this->tpl['DECK_COUNT'] = $deck_count;
        $this->tpl['DISCARD_COUNT'] = $discard_count;
    }
}
