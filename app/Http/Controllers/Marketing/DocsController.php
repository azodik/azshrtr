<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocsController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const PAGES = [
        'install' => 'Install',
        'configuration' => 'Configuration',
        'api-guide' => 'API guide',
        'custom-domains' => 'Custom domains',
        'billing' => 'Billing',
        'shared-hosting' => 'Shared hosting',
        'faq' => 'FAQ',
    ];

    /**
     * @return array<string, string>
     */
    public static function pages(): array
    {
        return self::PAGES;
    }

    public function index(): RedirectResponse
    {
        return redirect()->route('docs.show', ['page' => 'install']);
    }

    public function search(Request $request): JsonResponse
    {
        $query = Str::lower(trim((string) $request->query('q', '')));
        $results = [];

        if ($query !== '') {
            foreach (self::PAGES as $slug => $label) {
                $view = 'marketing.docs.'.$slug;
                $body = view()->exists($view)
                    ? (string) view($view, [
                        'docsPages' => self::PAGES,
                        'currentPage' => $slug,
                        'pageTitle' => $label,
                    ])->render()
                    : '';
                $text = trim((string) preg_replace('/\s+/', ' ', strip_tags($body)));

                if (Str::contains(Str::lower($label.' '.$text), $query)) {
                    $snippet = $this->snippet($text, $query);
                    $results[] = [
                        'slug' => $slug,
                        'title' => $label,
                        'url' => route('docs.show', ['page' => $slug]),
                        'snippet' => $snippet,
                    ];
                }
            }
        }

        return response()->json(['results' => array_slice($results, 0, 8)]);
    }

    private function snippet(string $text, string $query): string
    {
        $position = Str::position(Str::lower($text), $query);
        $start = max(0, ($position === false ? 0 : $position) - 60);

        return Str::limit(trim(substr($text, $start, 180)), 180);
    }

    public function show(string $page): View
    {
        abort_unless(array_key_exists($page, self::PAGES), 404);

        $view = $page === 'api-guide' ? 'api' : $page;

        return view('marketing.docs.'.$view, [
            'docsPages' => self::PAGES,
            'currentPage' => $page,
            'pageTitle' => self::PAGES[$page],
        ]);
    }
}
