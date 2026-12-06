<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Corrige o PATH da requisição quando o servidor embutido do PHP
 * (`php artisan serve`) polui o SCRIPT_NAME com um ARQUIVO ESTÁTICO
 * existente no meio da URL.
 *
 * Cenário real: a SPA Angular é publicada em `public/shop/` e servida
 * pela rota `shop/{any}`. Ao acessar `/shop/blog`, o servidor embutido
 * encontra `public/shop/index.html` (arquivo existente), define
 * SCRIPT_NAME=`/shop/index.html` e o Symfony passa a enxergar:
 *
 *     baseUrl = /shop   |   pathInfo = /blog
 *
 * O router então procura a rota `blog` — que não existe — em vez de
 * `shop/{any}` (404). Em produção (Apache/Nginx + front controller
 * `/index.php`) isso NÃO acontece; o middleware é um no-op nesses
 * ambientes (SCRIPT_NAME é sempre `/index.php`).
 *
 * A correção recalcula o pathInfo a partir do REQUEST_URI original
 * (única fonte confiável) e limpa os caches internos do Symfony.
 */
class FixStaticScriptName
{
    public function handle(Request $request, Closure $next): Response
    {
        $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');

        // Só interfere quando o "script" ancorado pelo servidor embutido é
        // um arquivo .html no meio do path (ex.: /shop/index.html) — nunca
        // o front controller real (/index.php) nem ambientes normais.
        if ($scriptName !== '' && $scriptName !== '/index.php' && str_ends_with($scriptName, '.html')) {
            $uri = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '/');

            // Normaliza o ambiente como se o front controller fosse o script.
            $request->server->set('SCRIPT_NAME', '/index.php');
            $request->server->set('PHP_SELF', '/index.php');
            $request->server->set('REQUEST_URI', $uri);

            // Limpa as propriedades lazy resolvidas pelo Symfony para que
            // baseUrl/pathInfo sejam recalculados a partir do ambiente novo.
            $this->clearCachedPathProperties($request);

            // O roteador lê o path a partir de pathInfo — já recalculado.
        }

        return $next($request);
    }

    /**
     * Zera as propriedades privadas de caminho do Request Symfony
     * (baseUrl/pathInfo/basePath são lazy e já podem ter sido lidos).
     */
    private function clearCachedPathProperties(Request $request): void
    {
        $mirror = new \ReflectionClass($request);

        // HttpFoundation Request mantém as props na instância; o
        // Illuminate\Http\Request herdadas delas.
        foreach (['pathInfo', 'baseUrl', 'basePath', 'requestUri'] as $prop) {
            if ($mirror->hasProperty($prop)) {
                $property = $mirror->getProperty($prop);
                $property->setAccessible(true);
                $property->setValue($request, null);
            }
        }
    }
}
