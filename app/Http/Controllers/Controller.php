<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Socle des controleurs.
 *
 * AuthorizesRequests n'est plus inclus par defaut depuis Laravel 11 : sans
 * lui, $this->authorize() et authorizeResource() n'existent pas, et les
 * policies ne seraient jamais consultees. Le defaut passerait d'ailleurs
 * inapercu en developpement, puisque l'absence de controle ne provoque
 * aucune erreur visible : les routes repondraient simplement a tout le
 * monde.
 *
 * authorizeResource() n'est volontairement pas utilise : il passe par
 * $this->middleware(), que le controleur de base de Laravel n'expose plus.
 * Chaque action appelle donc $this->authorize() explicitement, ce qui a
 * l'avantage de rendre le controle lisible la ou il s'applique. Pour store
 * et update, l'autorisation est portee par le Form Request, qui refuse
 * avant meme la validation.
 */
abstract class Controller
{
    use AuthorizesRequests;
}
