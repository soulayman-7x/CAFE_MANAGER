<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\KitchenService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class KitchenController extends Controller
{
    public function __construct(Session $session, Auth $auth, private readonly KitchenService $kitchen)
    {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $station = (string) $request->routeParam('station', 'bar');
        $board = $this->kitchen->stationBoard($station);
        return $this->view('kitchen/index', [
            'title' => __('kitchen.screen_title') . ' — ' . (current_locale() === 'fr' ? $board['station']['name_fr'] : $board['station']['name_ar']),
            'board' => $board,
            'stations' => $this->kitchen->stationsForCurrentBranch(),
            'scripts' => ['js/poll.js', 'js/kitchen.js'],
        ]);
    }

    public function poll(Request $request): Response
    {
        $station = (string) $request->routeParam('station', 'bar');
        $since = max(0, (int) $request->query('since', 0));
        return $this->json(true, $this->kitchen->poll($station, $since));
    }

    public function transition(Request $request): Response
    {
        $id = (int) $request->routeParam('itemId', 0);
        $data = $this->validate($request, ['status' => ['required', 'string', 'in:preparing,ready,served']]);
        return $this->json(true, $this->kitchen->transitionItem($id, (string) $data['status'], $request->ip(), $request->userAgent()));
    }

    public function cancel(Request $request): Response
    {
        $id = (int) $request->routeParam('itemId', 0);
        $data = $this->validate($request, ['reason' => ['required', 'string', 'min:2', 'max:500']]);
        return $this->json(true, $this->kitchen->cancelItem($id, (string) $data['reason'], $request->ip(), $request->userAgent()));
    }

    public function reopen(Request $request): Response
    {
        $id = (int) $request->routeParam('itemId', 0);
        return $this->json(true, $this->kitchen->reopenItem($id, $request->ip(), $request->userAgent()));
    }
}
