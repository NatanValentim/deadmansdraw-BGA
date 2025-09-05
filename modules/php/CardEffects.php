<?php
/**
 * CardEffects.php
 * Implementação dos efeitos das cartas especiais do Dead Man's Draw.
 *
 * Cada método implementa o efeito de uma carta específica.
 * Chame os métodos a partir do Game.php conforme necessário.
 */

namespace Bga\Games\deadMansDraw;

class CardEffects
{
    public function resolveCardEffect($game, $player_id, $card) {
        $card_type = $card['type'];
        switch ($card_type) {
            case 'anchor':
                self::resolveAnchor($game, $player_id, $card);
                break;
            case 'cannon':
                self::resolveCannon($game, $player_id, $card);
                break;
            case 'hook':
                self::resolveHook($game, $player_id, $card);
                break;
            // Adicione outros casos para cada tipo de carta especial...
            default:
                // Carta sem efeito especial
                break;
        }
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

    // Adicione outros métodos para cada tipo de carta especial...
}
