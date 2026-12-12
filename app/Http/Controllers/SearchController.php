<?php

namespace App\Http\Controllers;

use App\Queries\GlobalSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Recherche globale de la barre du haut, limitée à l'entreprise active et aux permissions de l'utilisateur.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request, GlobalSearch $search): View|RedirectResponse
    {
        $term = mb_substr(trim((string) $request->query('q')), 0, 100);
        $groups = $search->run($request->user(), $term);

        // Un seul résultat : ouverture directe de la fiche
        if ($groups->count() === 1 && count($groups[0]['items']) === 1 && $request->query('direct') !== '0') {
            return redirect()->to($groups[0]['items'][0]['url']);
        }

        return view('search.index', [
            'term' => $term,
            'groups' => $groups,
            'tooShort' => $term !== '' && mb_strlen($term) < GlobalSearch::MIN_LENGTH,
        ]);
    }

    /**
     * Suggestions instantanées pendant la saisie (liste déroulante de la barre du haut).
     */
    public function suggest(Request $request, GlobalSearch $search): JsonResponse
    {
        $term = mb_substr(trim((string) $request->query('q')), 0, 100);

        return response()->json([
            'term' => $term,
            'all_url' => route('search', ['q' => $term, 'direct' => 0]),
            'groups' => $search->run($request->user(), $term, 4)->map(fn (array $group) => [
                'label' => $group['label'],
                'items' => $group['items'],
            ])->values(),
        ]);
    }
}
