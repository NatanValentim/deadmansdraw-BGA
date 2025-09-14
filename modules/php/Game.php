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
 * Game.php
 *
 * This is the main file for your game logic.
 *
 * In this PHP file, you are going to defines the rules of the game.
 */
declare(strict_types=1);

namespace Bga\Games\deadMansDraw;

require_once(APP_GAMEMODULE_PATH . "module/table/table.game.php");

class Game extends \Table
{
    /**
     * Your global variables labels:
     *
     * Here, you can assign labels to global variables you are using for this game. You can use any number of global
     * variables with IDs between 10 and 99. If your game has options (variants), you also have to associate here a
     * label to the corresponding ID in `gameoptions.inc.php`.
     *
     * NOTE: afterward, you can get/set the global variables with `getGameStateValue`, `setGameStateInitialValue` or
     * `setGameStateValue` functions.
     */
    public function __construct()
    {
        parent::__construct();
        $this->initGameStateLabels([
            
        ]);

        $this->cards = self::getNew( "module.common.deck" );
	    $this->cards->init( "card" );
    }

    /**
     * Player action, example content.
     *
     * In this scenario, each time a player plays a card, this method will be called. This method is called directly
     * by the action trigger on the front side with `bgaPerformAction`.
     *
     * @throws BgaUserException
     */
    public function actPlayCard(int $card_id): void
    {
        // Retrieve the active player ID.
        $player_id = (int)$this->getActivePlayerId();

        // check input values
        $args = $this->argPlayerTurn();
        $playableCardsIds = $args['playableCardsIds'];
        if (!in_array($card_id, $playableCardsIds)) {
            throw new \BgaUserException('Invalid card choice');
        }

        // at the end of the action, move to the next state
        $this->gamestate->nextState("playCard");
    }

    public function actDrawCard() {
        $player_id = self::getActivePlayerId();
        $currentCard = $this->cards->pickCardForLocation('deck', 'cardsontable');

        $this->countCardsAndNotify(
            'drawCard',
            '${player_name} draws a card.',
            array(
                'value' => $currentCard
            ));

        $id = $currentCard['id'];
        $type = $currentCard['type'];
        $type_arg = $currentCard['type_arg'];
        $location = $currentCard['location'];
        $location_arg = $currentCard['location_arg'];

        $query_values[] = vsprintf("('%s', '%s', '%s', '%d')", [
            $type,
            $type_arg,
            $location,
            $location_arg
        ]);

        static::DbQuery(
            sprintf(
                "UPDATE card SET card_type = '%s', card_type_arg = '%s', card_location = '%s', card_location_arg = '%d' WHERE card_id = %d",
                $type,
                $type_arg,
                $location,
                $location_arg,
                $id
            )
        );

        $cards_on_table = $this->cards->getCardsInLocation('cardsontable');
        if ($this->hasDuplicateTypes($cards_on_table)) {
            $this->bustPlayer();
            $this->gamestate->nextState("pass");
        } else {
            // Chama o efeito da carta, se houver
            require_once(__DIR__ . '/EffectsEngine.php');
            $effectsEngine = new \Bga\Games\deadMansDraw\EffectsEngine();
    
            // Give some extra time to the active player when he completed an action
            $this->giveExtraTime($player_id);
            
            $effectsEngine->resolveCardEffect($this, $player_id, $currentCard);
            $this->gamestate->nextState('resolveSuitAbility');
        }
    }

    // Player chooses one card from the revealed discard (map effect)
    // public function actChooseDiscardCard(int $card_id) // TODO: Implement this action as Map effect
    // {
    //     $player_id = (int)$this->getActivePlayerId();

    //     var_dump($card_id);
        
    //     require_once(__DIR__ . '/EffectsEngine.php');
    //     $effectsEngine = new \Bga\Games\deadMansDraw\EffectsEngine();

    //     // Delegate validation, moving and notifying to EffectsEngine
    //     $effectsEngine->chooseDiscardCard($this, $player_id, $card_id);

    //     // Continue game as after a normal draw
    //     $this->gamestate->nextState('drawCard');
    // }

    public function countCardsAndNotify($notifType, $message, $notifObject = []) {
        $deck_count = $this->cards->countCardInLocation('deck');
        $discard_count = $this->cards->countCardInLocation('discard');
        $player_id = (int)$this->getActivePlayerId();

        $notifObject['deck_count'] = $deck_count;
        $notifObject['discard_count'] = $discard_count;
        $notifObject['player_id'] = $player_id;
        $notifObject['player_name'] = $this->getActivePlayerName();

        $this->notifyAllPlayers(
            $notifType,
            clienttranslate($message),
            $notifObject
        );

    }
    
    public function bustPlayer() {
        // Move all cards from 'cardsontable' to 'discard' in the DB immediately
        $cards_on_table = $this->cards->getCardsInLocation('cardsontable');
        foreach ($cards_on_table as $card_id => $card) {
            $this->cards->moveCard($card_id, 'discard');
            static::DbQuery(
                sprintf(
                    "UPDATE card SET card_location = 'discard', card_location_arg = 0 WHERE card_id = %d",
                    $card_id
                )
            );
        }

        // Notify all players immediately about the bust
        $this->countCardsAndNotify(
            'playerBust',
            '${player_name} was busted! All cards on table go to discard.',
            array(
                "cards_busted" => array_values($cards_on_table)
            ));


        // Continue to bustDelay state for UI delay/animation
        $this->gamestate->nextState('bustDelay');
    }

    // Add this new state handler:
    public function stBustDelay() {
        // Wait for 2 seconds (simulate delay for client)
        // In BGA, you can't actually sleep, but you can use a client-side timer to call the next action after 2 seconds.
        // So here, just move the cards now.

        $cards_on_table = $this->cards->getCardsInLocation('cardsontable');
        foreach ($cards_on_table as $card_id => $card) {
            $this->cards->moveCard($card_id, 'discard');
            static::DbQuery(
                sprintf(
                    "UPDATE card SET card_location = 'discard', card_location_arg = 0 WHERE card_id = %d",
                    $card_id
                )
            );
        }

        // $this->setGameStateValue('bust_pending', 0); // Clear bust pending

        // Notify all players that cards have been moved (optional)
        $this->notifyAllPlayers(
            "cardsDiscardedAfterBust",
            clienttranslate('All cards on table have been moved to discard.'),
            [
                "cards_discarded" => array_values($cards_on_table)
            ]
        );

        // Continue to next state
        $this->gamestate->nextState("pass");
    }

    public function hasDuplicateTypes($array) {
        if (!is_array($array) || empty($array)) {
            return false;
        }
        
        $typeCount = [];
        foreach ($array as $item) {
            if (is_array($item) && isset($item['type'])) {
                $type = $item['type'];
                
                // Conta a ocorrência de cada type
                if (!isset($typeCount[$type])) {
                    $typeCount[$type] = 0;
                }
                $typeCount[$type]++;
                
                // Retorna true assim que encontrar uma duplicidade
                if ($typeCount[$type] > 1) {
                    return true;
                }
            }
        }
        
        return false;
    }

    public function actPass(): void // TODO: Implement the pass action
    {
        // Retrieve the active player ID.
        $player_id = (int)$this->getActivePlayerId();

        // Move all cards from 'cardsontable' to the player's table (playertable)
        $cards_on_table = $this->cards->getCardsInLocation('cardsontable');
        foreach ($cards_on_table as $card_id => $card) {
            $this->cards->moveCard($card_id, 'playertable', $player_id);
            static::DbQuery(
                sprintf(
                    "UPDATE card SET card_location = 'playertable', card_location_arg = %d WHERE card_id = %d",
                    $player_id,
                    $card_id
                )
            );
        }

        // Notify all players about the choice to pass and the cards moved
        $this->notifyAllPlayers(
            "cardPlayed",
            clienttranslate('${player_name} passes and takes all cards'),
            [
                "player_id" => $player_id,
                "player_name" => $this->getActivePlayerName(),
                "cards_taken" => array_values($cards_on_table),
                // include the updated snapshot of the player's table so clients can re-render immediately
                "player_table" => array_values($this->cards->getCardsInLocation('playertable', $player_id))
            ]
        );

        // at the end of the action, move to the next state
        $this->gamestate->nextState("pass");
    }

    /**
     * Game state arguments, example content.
     *
     * This method returns some additional information that is very specific to the `playerTurn` game state.
     *
     * @return array
     * @see ./states.inc.php
     */
    public function argPlayerTurn(): array
    {
        // Get some values from the current game situation from the database.

        return [
            "playableCardsIds" => [1, 2],
        ];
    }

    /**
     * Compute and return the current game progression.
     *
     * The number returned must be an integer between 0 and 100.
     *
     * This method is called each time we are in a game state with the "updateGameProgression" property set to true.
     *
     * @return int
     * @see ./states.inc.php
     */
    public function getGameProgression()
    {
        // TODO: compute and return the game progression

        return 0;
    }

    /**
     * Game state action, example content.
     *
     * The action method of state `nextPlayer` is called everytime the current game state is set to `nextPlayer`.
     */
    public function stNextPlayer(): void {
        // Retrieve the active player ID.
        $player_id = (int)$this->getActivePlayerId();

        // Give some extra time to the active player when he completed an action
        $this->giveExtraTime($player_id);
        
        $this->activeNextPlayer();

        // Go to another gamestate
        // Here, we would detect if the game is over, and in this case use "endGame" transition instead 
        $this->gamestate->nextState("nextPlayer");
    }

    public function resolveSuitAbility(): void {
        // Retrieve the active player ID.
        $player_id = (int)$this->getActivePlayerId();

        // Go to another gamestate
        $this->gamestate->nextState("playAgain");
    }

    /**
     * Migrate database.
     *
     * You don't have to care about this until your game has been published on BGA. Once your game is on BGA, this
     * method is called everytime the system detects a game running with your old database scheme. In this case, if you
     * change your database scheme, you just have to apply the needed changes in order to update the game database and
     * allow the game to continue to run with your new version.
     *
     * @param int $from_version
     * @return void
     */
    public function upgradeTableDb($from_version)
    {
        //       if ($from_version <= 1404301345)
        //       {
        //            // ! important ! Use DBPREFIX_<table_name> for all tables
        //
        //            $sql = "ALTER TABLE DBPREFIX_xxxxxxx ....";
        //            $this->applyDbUpgradeToAllDB( $sql );
        //       }
        //
        //       if ($from_version <= 1405061421)
        //       {
        //            // ! important ! Use DBPREFIX_<table_name> for all tables
        //
        //            $sql = "CREATE TABLE DBPREFIX_xxxxxxx ....";
        //            $this->applyDbUpgradeToAllDB( $sql );
        //       }
    }

    /*
     * Gather all information about current game situation (visible by the current player).
     *
     * The method is called each time the game interface is displayed to a player, i.e.:
     *
     * - when the game starts
     * - when a player refreshes the game page (F5)
     */
    protected function getAllDatas()
    {
        $result = [];

        // WARNING: We must only return information visible by the current player.
        $current_player_id = (int) $this->getCurrentPlayerId();

        // Get information about players.
        $result["players"] = $this->getCollectionFromDb(
            "SELECT player_id, player_score score FROM player"
        );

        // Adiciona todas as cartas nas mesas dos jogadores
        $player_tables = [];
        foreach ($result["players"] as $player_id => $info) {
            $player_tables[$player_id] = $this->cards->getCardsInLocation('playertable', $player_id);
        }
        $result["player_tables"] = $player_tables;

        // TODO: Gather all information about current game situation (visible by player $current_player_id).

        return $result;
    }

    /**
     * Returns the game name.
     *
     * IMPORTANT: Please do not modify.
     */
    protected function getGameName()
    {
        return "deadmansdraw";
    }

    /**
     * This method is called only once, when a new game is launched. In this method, you must setup the game
     *  according to the game rules, so that the game is ready to be played.
     */
    protected function setupNewGame($players, $options = []): void
    {
        // // Initialize default player colors
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];
        $values = [];

        // Set the colors of the players with HTML color code
        // The default below is red/green/blue/orange/brown
        // The number of colors defined here must correspond to the maximum number of players allowed for the gams
        // $default_colors = array( "ff0000", "008000", "0000ff", "ffa500", "773300" );

        // Create players
        foreach ($players as $player_id => $player) {
            // Now you can access both $player_id and $player array
            $query_values[] = vsprintf("('%s', '%s', '%s', '%s', '%s')", [
                $player_id,
                array_shift($default_colors),
                $player["player_canal"],
                addslashes($player["player_name"]),
                addslashes($player["player_avatar"]),
            ]);
        }

        // Create players based on generic information.
        //
        // NOTE: You can add extra field on player table in the database (see dbmodel.sql) and initialize
        // additional fields directly here.
        static::DbQuery(
            sprintf(
                "INSERT INTO player (player_id, player_color, player_canal, player_name, player_avatar) VALUES %s",
                implode(",", $query_values)
            )
        );

        self::reattributeColorsBasedOnPreferences( $players, array(  "ff0000", "008000", "0000ff", "ffa500", "773300" ) );
        self::reloadPlayersBasicInfos();

        // Atribui cores com base nas preferências dos jogadores
        self::reattributeColorsBasedOnPreferences($players, ["ff0000", "008000", "0000ff", "ffa500", "773300"]);

        // Recarrega as informações básicas dos jogadores
        self::reloadPlayersBasicInfos();

        /* Define suits and initialize the deck */
        $suits = ['anchor', 'hook', 'cannon', 'key', 'chest', 'map', 'oracle', 'sword', 'kraken', 'mermaid'];
        $deck = array();
        $discard = array();

        foreach ($suits as $suit) {
            if ($suit === 'mermaid') {
                for ($value = 5; $value <= 9; $value++) {
                    $deck[] = ['type' => $suit, 'type_arg' => $value, 'nbr' => 1];
                }
                $discard[] = ['type' => $suit, 'type_arg' => 4, 'nbr' => 1];
            } else {
                for ($value = 3; $value <= 7; $value++) {
                    $deck[] = ['type' => $suit, 'type_arg' => $value, 'nbr' => 1];
                }
                $discard[] = ['type' => $suit, 'type_arg' => 2, 'nbr' => 1];
            }

        }

        $this->cards->createCards($deck, 'deck');
        $this->cards->createCards($discard, 'discard');
        
        // Shuffle deck and discard
        $this->cards->shuffle('deck');
        $this->cards->shuffle('discard');
        
        $this->trace('Deck initialized successfully!');
        $this->activeNextPlayer();
    }

    /**
     * Método para escapar strings de forma segura.
     * Evita SQL injection e problemas com caracteres especiais.
     */
    private static function escapeString(string $value): string
    {
        return addslashes($value);
    }
    
    /**
     * This method is called each time it is the turn of a player who has quit the game (= "zombie" player).
     * You can do whatever you want in order to make sure the turn of this player ends appropriately
     * (ex: pass).
     *
     * Important: your zombie code will be called when the player leaves the game. This action is triggered
     * from the main site and propagated to the gameserver from a server, not from a browser.
     * As a consequence, there is no current player associated to this action. In your zombieTurn function,
     * you must _never_ use `getCurrentPlayerId()` or `getCurrentPlayerName()`, otherwise it will fail with a
     * "Not logged" error message.
     *
     * @param array{ type: string, name: string } $state
     * @param int $active_player
     * @return void
     * @throws feException if the zombie mode is not supported at this game state.
     */
    protected function zombieTurn(array $state, int $active_player): void
    {
        $state_name = $state["name"];

        if ($state["type"] === "activeplayer") {
            switch ($state_name) {
                default:
                {
                    $this->gamestate->nextState("zombiePass");
                    break;
                }
            }

            return;
        }

        // Make sure player is in a non-blocking status for role turn.
        if ($state["type"] === "multipleactiveplayer") {
            $this->gamestate->setPlayerNonMultiactive($active_player, '');
            return;
        }

        throw new \feException("Zombie mode not supported at this game state: \"{$state_name}\".");
    }
}
