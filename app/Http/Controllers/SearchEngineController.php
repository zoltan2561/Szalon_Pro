<?php

namespace App\Http\Controllers;

use App\Models\Salon;
use App\Services\Availability;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SearchEngineController extends Controller
{
    public function sitemap(Request $request, Availability $availability): Response
    {
        $salon = Salon::current();
        abort_unless($this->isPublic($salon, $availability), 404);

        $routes = $salon->demo ? ['home'] : ['home', 'privacy'];
        $urls = '';
        foreach ($routes as $name) {
            $url = $request->getSchemeAndHttpHost().route($name, absolute: false);
            $urls .= '<url><loc>'.htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc></url>';
        }

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(Request $request, Availability $availability): Response
    {
        $lines = ['User-agent: *', 'Disallow: /foadmin', 'Disallow: /admin', 'Disallow: /szalon-admin'];
        if ($this->isPublic(Salon::current(), $availability)) {
            array_push($lines, 'Disallow: /foglalas', 'Disallow: /kezeles', 'Disallow: /belepes', 'Sitemap: '.$request->getSchemeAndHttpHost().route('demo.sitemap', absolute: false));
        } else {
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function isPublic(Salon $salon, Availability $availability): bool
    {
        return $salon->published && ($salon->demo || $availability->ready());
    }
}
