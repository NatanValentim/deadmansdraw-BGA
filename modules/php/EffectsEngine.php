<?php
/**
 * EffectsEngine.php
 * Implementação dos efeitos das cartas especiais do Dead Man's Draw.
 *
 * Cada método implementa o efeito de uma carta específica.
 * Chame os métodos a partir do Game.php conforme necessário.
 */

namespace Bga\Games\deadMansDraw;

class EffectsEngine
{
    /**
     * Resolve a carta especial quando ela é comprada/colocada na mesa.
     * Retorna true se a resolução requerer que o fluxo do jogo seja pausado
     * aguardando uma ação do jogador (por exemplo: Map reveal -> player chooses a discard card).
     */
    public function resolveCardEffect($game, $player_id, $card)
    {
        $card_type = isset($card['type']) ? $card['type'] : null;
        switch ($card_type) {
            case 'anchor':
                $this->resolveAnchor($game, $player_id, $card);
                break;
            case 'cannon':
                $this->resolveCannon($game, $player_id, $card);
                break;
            case 'hook':
                $this->resolveHook($game, $player_id, $card);
                break;
            case 'map':
                // $this->handleMapDraw($game, $player_id, $card);
                break;
            case 'oracle':
                $this->resolveOracle($game, $player_id, $card);
                break;
            default:
                // Carta sem efeito especial
                break;
        }

        return false;
    }
    // Exemplo de efeito: Anchor
    function resolveAnchor($game, $player_id, $card) {
        // Implemente o efeito da âncora aqui
        // $game é a instância do Game
    }

    // Exemplo de efeito: Cannon
    function resolveCannon($game, $player_id, $card) {
        // Implemente o efeito do canhão aqui
    }

    // Exemplo de efeito: Hook
    function resolveHook($game, $player_id, $card) {
        // Implemente o efeito do gancho aqui
    }

    // Exemplo de efeito: Oracle
    function resolveOracle($game, $player_id, $card) {
        // Oracle effect: peek the top card of the deck (without drawing) and notify clients
        // so the client can show the top card artwork on the deck for the active player.
        $deckTopCard = $game->cards->getCardOnTop('deck');
        if (empty($deckTopCard)) {
            // nothing to reveal
            return false;
        }

        // Notify clients: use countCardsAndNotify so pile counts/player info are present
        $game->countCardsAndNotify(
            'oracleReveal',
            '${player_name} peeks at the top of the deck with Oracle.',
            array('top_card' => $deckTopCard)
        );
    }

    // Adicione outros métodos para cada tipo de carta especial...

    /**
     * Handle Map card when drawn: reveal up to 3 top cards from discard and notify clients.
     * Returns true to indicate the game flow should pause awaiting player's choice.
     */
    public function handleMapDraw($game, $player_id, $card)
    {
        // Delegate to the newer resolveMapEffect implementation
        return $this->resolveMapEffect($game, $player_id, $card);
    }

    /**
     * New: Resolve Map effect flow: shuffle discard, take up to 3 top cards, notify active player
     * with the revealed set and pause the game flow awaiting their mandatory choice.
     * Returns true when the flow should be paused (waiting for player action).
     */
    public function resolveMapEffect($game, $player_id, $card)
    {
        // 1) Verify discard is not empty
        $discardCount = $game->cards->countCardInLocation('discard');
        if ($discardCount <= 0) {
            // Nothing to reveal; send a normal draw notification and continue
            $game->countCardsAndNotify(
                'drawCard',
                '${player_name} draws a card.',
                array('value' => $card)
            );
            return false;
        }

        // 2) Shuffle the discard pile so revealed cards are random
        $game->cards->shuffle('discard');

        // 3) Peek up to 3 cards from the top of discard
        $discardCards = $game->cards->getCardsInLocation('discard');
        $discardVals = array_values($discardCards);
        // take last N elements as the "top" of the pile
        $revealed = array_slice($discardVals, -3);

        // 4) Notify players (client will present a mandatory modal to the active player)
        // Use the same notification used for drawCard but include revealed_discard
        $game->countCardsAndNotify(
            'drawCard',
            '${player_name} draws a card.',
            array(
                'value' => $card,
                'revealed_discard' => $revealed,
            )
        );

        // Returning true signals the caller to pause until the player chooses one of the revealed cards
        return true;
    }

    /**
     * Perform the logic when a player chooses one of the revealed discard cards (Map effect).
     * This was previously implemented in Game::actChooseDiscardCard; moved here to centralize card effects.
     */
    public function chooseDiscardCard($game, $player_id, $card_id)
    {
        // Validate the card is in discard
        $cards_in_discard = $game->cards->getCardsInLocation('discard');
        if (!isset($cards_in_discard[$card_id])) {
            throw new \BgaUserException('Selected card is not available in discard');
        }

        // Move chosen card to player's cardsontable
        $game->cards->moveCard($card_id, 'cardsontable', $player_id);
        static::DbQuery(
            sprintf(
                "UPDATE card SET card_location = 'cardsontable' WHERE card_id = %d",
                $player_id,
                $card_id
            )
        );

        $cards_on_table = $this->cards->getCardsInLocation('cardsontable');

        $game->notifyAllPlayers(
            'cardPlayed',
            clienttranslate('${player_name} takes a card from the discard.'),
            [
                'player_id' => $player_id,
                'player_name' => $game->getActivePlayerName(),
                'cards_taken' => array_values($cards_on_table),
                // include the updated snapshot of the player's table so clients can re-render immediately
                "player_table" => array_values($this->cards->getCardsInLocation('playertable', $player_id))
            ]
        );

        // Update deck/discard counts for clients
        $game->countCardsAndNotify('updatePiles', 'Updated piles');

        // 6) After placement, immediately check for "capture" (understood as bust)
        // Check the full play area of the player (their playertable) including the new card
        // $player_table_after = array_values($game->cards->getCardsInLocation('playertable', $player_id));
        // if ($game->hasDuplicateTypes($player_table_after)) {
        //     // The player's play area contains duplicate types -> treat as a bust
        //     // Move all cards from that player's playertable to discard
        //     foreach ($player_table_after as $c) {
        //         $cid = isset($c['id']) ? $c['id'] : (isset($c['card_id']) ? $c['card_id'] : null);
        //         if ($cid === null) continue;
        //         $game->cards->moveCard($cid, 'discard');
        //         static::DbQuery(
        //             sprintf(
        //                 "UPDATE card SET card_location = 'discard', card_location_arg = 0 WHERE card_id = %d",
        //                 $cid
        //             )
        //         );
        //     }

        //     // Notify all players about the bust originating from the player's play area
        //     $game->countCardsAndNotify(
        //         'playerBust',
        //         '${player_name} was busted! Cards from their play area go to discard.',
        //         [
        //             'cards_busted' => $player_table_after,
        //         ]
        //     );
        // }
    }
}
