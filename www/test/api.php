<?php

class IsaacApi
{
    private string $baseUrl = 'https://bindingofisaacrebirth.wiki.gg/api.php';
    private string $userAgent = 'Mozilla/5.0 (compatible; IsaacCommunity/1.0; +https://example.org)';
    public ?string $lastError = null;

    /**
     * Esegue una chiamata GET generica all'API di wiki.gg e restituisce l'array JSON decodificato.
     */
    private function request(array $params): ?array
    {
        $params['format'] = 'json';
        $base = trim($this->baseUrl);
        $queryString = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $url = $base . '?' . $queryString;

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Language: it-IT,it;q=0.9'
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);

        if ($response === false || $httpCode !== 200) {
            $this->lastError = "URL: [$url] | HTTP: $httpCode | cURL: $curlErr | Risposta: " . substr((string)$response, 0, 200);
            return null;
        }

        $this->lastError = null;
        return json_decode($response, true);
    }

    /**
     * Cerca SOLO tra gli Item (attivi e passivi), escludendo personaggi, boss, stanze e trinket.
     */
    public function searchItems(string $query, int $limit = 10): array
    {
        return $this->searchByCategory($query, 'Collectibles', $limit);
    }

    /**
     * Cerca SOLO tra i Personaggi (normali e Tainted).
     */
        public function searchCharacters(string $query, int $limit = 10): array
    {
        $cleanQuery = trim($query);
        if ($cleanQuery === '') {
            return [];
        }

        // MediaWiki ignora i simboli "?", quindi gestiamo manualmente "???" e "Blue Baby"
        if ($cleanQuery === '???' || strcasecmp($cleanQuery, 'Blue Baby') === 0) {
            return ['??? (character)', 'Tainted ???'];
        }

        // Se l'utente scrive "Tainted ???", restituiamo subito il risultato esatto
        if (strcasecmp($cleanQuery, 'Tainted ???') === 0) {
            return ['Tainted ???'];
        }

        return $this->searchByCategory($cleanQuery, 'Characters', $limit);
    }


    /**
     * Metodo privato che sfrutta il motore di ricerca MediaWiki filtrando per Categoria.
     */
    private function searchByCategory(string $query, string $category, int $limit): array
    {
        $cleanQuery = trim($query);
        if ($cleanQuery === '') {
            return [];
        }

        $searchString = $cleanQuery . ' incategory:"' . $category . '"';

        $data = $this->request([
            'action' => 'query',
            'list' => 'search',
            'srsearch' => $searchString,
            'srlimit' => $limit,
            'srnamespace' => 0
        ]);

        $results = [];
        $searchList = $data['query']['search'] ?? [];

        foreach ($searchList as $entry) {
            if (isset($entry['title'])) {
                $results[] = $entry['title'];
            }
        }

        return $results;
    }

    /**
     * Restituisce sia il titolo ufficiale normalizzato (con maiuscole corrette) sia il wikitext della pagina.
     */
    public function getPageData(string $pageTitle): ?array
    {
        $clean = trim($pageTitle);
        if ($clean === '') {
            return null;
        }

        // 1. Prova prima normalizzando le iniziali in maiuscolo (es. "car battery" -> "Car Battery")
        //    mantenendo però intatto l'input se contiene già maiuscole volontarie (es. "The D6")
        $candidate = ($clean === strtolower($clean)) ? ucwords($clean) : $clean;
        $formattedTitle = str_replace(' ', '_', $candidate);

        $data = $this->request([
            'action' => 'parse',
            'page' => $formattedTitle,
            'prop' => 'wikitext|text|images',
            'redirects' => 1
        ]);

        // 2. Fallback: se la pagina non esiste ancora (es. preposizioni minuscole come "Book of Shadows"),
        //    chiede a MediaWiki il titolo esatto tramite opensearch e riprova
        if (!isset($data['parse']['wikitext']['*'])) {
            $searchFallback = $this->request([
                'action' => 'opensearch',
                'search' => $clean,
                'limit' => 1
            ]);

            $exactTitle = $searchFallback[1][0] ?? null;
            if (!$exactTitle) {
                return null;
            }

            $data = $this->request([
                'action' => 'parse',
                'page' => str_replace(' ', '_', $exactTitle),
                'prop' => 'wikitext|text|images',
                'redirects' => 1
            ]);

            if (!isset($data['parse']['wikitext']['*'])) {
                return null;
            }
        }

        return [
            'title' => $data['parse']['title'],
            'wikitext' => $data['parse']['wikitext']['*'],
            'html' => $data['parse']['text']['*'] ?? '',
            'images' => $data['parse']['images'] ?? []
        ];
    }


    public function getItemDetails(string $itemName): ?array
    {
        $pageData = $this->getPageData($itemName);
        if (!$pageData) {
            return null;
        }

        $wikitext = $pageData['wikitext'];

        // Verifica che sia un Item
        $hasId = preg_match('/\|\s*id\s*=\s*\d+/i', $wikitext);
        $hasItemFields = preg_match('/\|\s*(quality|quote|recharge|pool)\s*=/i', $wikitext);
        if (!$hasId || !$hasItemFields) {
            return null;
        }

        $officialName = $pageData['title'];
        $id = $this->extractInfoboxField($wikitext, 'id');
        $tagline = $this->cleanWikiText($this->extractInfoboxField($wikitext, 'quote') ?? '');
        // Estrae la qualità più recente (da 0 a 4), anche se ci sono template DLC come {{dlc|r}} 4 {{dlc|rp}} 3
        $rawQuality = $this->extractInfoboxField($wikitext, 'quality') ?? '0';
        preg_match_all('/\b([0-4])\b/', $rawQuality, $qMatches);
        $quality = !empty($qMatches[1]) ? (int) end($qMatches[1]) : 0;
        $description = $this->extractDescriptionFromHtml($pageData['html']);

        // 1. Cerca le cariche nell'infobox (charges, recharge, maxcharges, charge) o nel template {{recharge|X}}
        $rawRecharge = $this->extractInfoboxField($wikitext, 'charges')
            ?? $this->extractInfoboxField($wikitext, 'recharge')
            ?? $this->extractInfoboxField($wikitext, 'maxcharges')
            ?? $this->extractInfoboxField($wikitext, 'charge')
            ?? '';

        if ($rawRecharge === '' && preg_match('/\{\{\s*recharge\s*\|\s*([^}]+)\}\}/i', $wikitext, $tplMatch)) {
            $rawRecharge = $tplMatch[1];
        }

        // Estrae l'ultimo numero presente (es. 6 per The D6, 4 per Void in Repentance+)
        preg_match_all('/(\d+)/', $rawRecharge, $rMatches);
        $extractedCharges = !empty($rMatches[1]) ? (int) end($rMatches[1]) : null;

        // 2. Determina il tipo: è 'active' se ha cariche oppure se nella pagina è definito "activated item"
        $rawType = strtolower($this->extractInfoboxField($wikitext, 'type') ?? '');
        if ($extractedCharges !== null || str_contains($rawType, 'activ') || stripos($description, 'activated item') !== false) {
            $type = 'active';
            $maxCharges = $extractedCharges ?? 0; // 0 per gli attivi illimitati/a uso singolo senza barra
        } else {
            $type = ($rawType !== '') ? $rawType : 'passive';
            $maxCharges = null;
        }


        // 1. IMMAGINE: cerca nella lista ufficiale dei file della pagina quello che inizia con "Collectible_" e finisce con "_icon.png"
        $imageUrl = '';
        foreach ($pageData['images'] as $imgFile) {
            if (preg_match('/^Collectible_.*_icon\.png$/i', $imgFile)) {
                $imageUrl = $this->getImageUrl($imgFile) ?? '';
                if ($imageUrl !== '') {
                    break;
                }
            }
        }
        if ($imageUrl === '') {
            $imageUrl = $this->getMainPageImage($officialName) ?? '';
        }

                return [
            'id' => $id ? (int) $id : null,
            'item_name' => $officialName,
            'tagline' => $tagline,
            'item_type' => $type,
            'quality' => $quality,
            'item_description' => $description,
            'image_url' => $imageUrl,
            'max_charges' => $maxCharges
        ];
    }


    /**
     * Recupera i dettagli strutturati di un Personaggio, pronti per l'INSERT nella tabella `character`.
     * Restituisce null se la pagina non esiste o non è un Personaggio.
     */
    public function getCharacterDetails(string $characterName): ?array
    {
        $cleanInput = trim($characterName);

        // Risolve automaticamente "???" o "Blue Baby" nella pagina esatta del personaggio
        $cleanInput = trim($characterName);

        // Passiamo "Blue Baby" invece di "???" per evitare i caratteri "?" nell'URL:
        if ($cleanInput === '???' || strcasecmp($cleanInput, '??? (character)') === 0 || strcasecmp($cleanInput, 'Blue Baby') === 0) {
            $cleanInput = 'Blue Baby';
        } elseif (strcasecmp($cleanInput, 'Tainted ???') === 0 || strcasecmp($cleanInput, 'Tainted Blue Baby') === 0) {
            $cleanInput = 'Tainted Blue Baby';
        }

        $pageData = $this->getPageData($cleanInput);
        if (!$pageData) {
            return null;
        }

        $wikitext = $pageData['wikitext'];

        // Verifica di sicurezza: deve essere un Personaggio
        if (stripos($wikitext, 'Infobox character') === false) {
            return null;
        }

        // Pulisce il titolo rimuovendo eventuale "(character)" così nel DB viene salvato come "???"
        $officialName = trim(str_replace('(character)', '', $pageData['title']));

        $id = $this->extractInfoboxField($wikitext, 'id');
        $isTainted = str_starts_with($officialName, 'Tainted ');

        // Estrae la descrizione dall'infobox o dall'HTML
        $rawDesc = $this->extractInfoboxField($wikitext, 'abilities')
            ?? $this->extractInfoboxField($wikitext, 'notes')
            ?? $this->extractDescriptionFromHtml($pageData['html']);
        $cleanDescription = $this->cleanWikiText($rawDesc);

        // 1. Cerca nella lista ufficiale dei file della pagina l'immagine del personaggio
        $imageUrl = '';
        foreach ($pageData['images'] as $imgFile) {
            if (preg_match('/^Character_.*_appearance\.png$/i', $imgFile)) {
                $imageUrl = $this->getImageUrl($imgFile) ?? '';
                if ($imageUrl !== '') {
                    break;
                }
            }
        }

        // 2. Fallback classico (sostituisce ??? con Blue Baby)
        if ($imageUrl === '') {
            $imageName = str_replace('???', 'Blue Baby', $officialName);
            $imageUrl = $this->getImageUrl("Character_{$imageName}_appearance.png")
                ?? $this->getMainPageImage($pageData['title'])
                ?? '';
        }

        return [
            'id' => $id !== null ? (int) $id : null,
            'character_name' => $officialName,
            'is_tainted' => $isTainted ? 1 : 0,
            'character_description' => $cleanDescription,
            'image_url' => $imageUrl
        ];
    }



    /**
     * Recupera l'URL diretto di un file immagine specifico caricato su wiki.gg.
     */
    public function getImageUrl(string $filename): ?string
    {
        $formattedFile = 'File:' . str_replace(' ', '_', $filename);

        $data = $this->request([
            'action' => 'query',
            'titles' => $formattedFile,
            'prop' => 'imageinfo',
            'iiprop' => 'url'
        ]);

        $pages = $data['query']['pages'] ?? [];
        foreach ($pages as $page) {
            if (isset($page['imageinfo'][0]['url'])) {
                return $page['imageinfo'][0]['url'];
            }
        }

        return null;
    }

    /**
     * Fallback: recupera l'immagine principale associata alla pagina MediaWiki.
     */
    private function getMainPageImage(string $officialTitle): ?string
    {
        $data = $this->request([
            'action' => 'query',
            'titles' => $officialTitle,
            'prop' => 'pageimages',
            'piprop' => 'original'
        ]);

        $pages = $data['query']['pages'] ?? [];
        foreach ($pages as $page) {
            if (isset($page['original']['source'])) {
                return $page['original']['source'];
            }
        }

        return null;
    }

    /**
     * Estrae un parametro dal template Infobox nel wikitext.
     */
        private function extractInfoboxField(string $wikitext, string $field): ?string
    {
        // Cattura tutto dal "= " fino alla riga successiva che inizia con "|" o "}}"
        $pattern = '/^\s*\|\s*' . preg_quote($field, '/') . '\s*=\s*(.*?)(?=\n\s*\||\n\s*\}\})/ims';
        if (preg_match($pattern, $wikitext, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }


    /**
     * Rimuove la sintassi tipica della Wiki (link [[...]], template {{...}}, grassetti) rendendo il testo pulito.
     */
    private function cleanWikiText(string $text): string
    {
        $text = preg_replace('/\[\[(?:[^|\]]*\|)?([^\]]+)\]\]/', '$1', $text);
        $text = preg_replace('/\{\{[^}]+\}\}/', '', $text);
        $text = str_replace(["'''", "''"], '', $text);

        return trim($text);
    }

    private function extractDescriptionFromHtml(string $html): string
    {
        if ($html === '') {
            return 'Nessuna descrizione disponibile.';
        }

        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        $xpath = new DOMXPath($dom);

        // Rimuove tabelle infobox, indici e note per leggere solo il testo descrittivo
        foreach ($xpath->query('//table | //div[contains(@class,"infobox")] | //div[@id="toc"] | //sup') as $node) {
            $node->parentNode->removeChild($node);
        }

        // Cerca i paragrafi <p> o i punti elenco <li> della sezione Effects
        $texts = [];
        foreach ($xpath->query('//p | //ul/li') as $el) {
            $line = trim(preg_replace('/\s+/', ' ', $el->textContent));
            // Salta righe vuote o troppo corte
            if (mb_strlen($line) > 15) {
                $texts[] = $line;
                if (count($texts) >= 3) {
                    break;
                }
            }
        }

        return !empty($texts) ? implode(' ', $texts) : 'Nessuna descrizione disponibile.';
    }

}

?>