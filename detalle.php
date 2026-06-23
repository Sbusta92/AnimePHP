<?php
header('Content-Type: application/json; charset=utf-8');

$titulo = $_GET['titulo'] ?? '';
$titulo = trim($titulo);

if ($titulo === '') {
    echo json_encode(['error' => 'Sin título']);
    exit;
}

$filename = __DIR__ . '/anime_data.json';

/* ---------------------------------------------------
   1) BÚSQUEDA CON ANILIST (GraphQL)
--------------------------------------------------- */
$query = '
query ($search: String) {
  Page(perPage: 1) {
    media(search: $search, type: ANIME) {
      title {
        romaji
        english
        native
      }
      description
      coverImage {
        large
      }
      episodes
      type
      averageScore
      seasonYear
      siteUrl
      genres

      streamingEpisodes {
        title
        thumbnail
        url
      }
    }
  }
}';

$variables = ['search' => $titulo];

$options = [
    'http' => [
        'header'  => "Content-Type: application/json\r\n",
        'method'  => 'POST',
        'content' => json_encode(['query' => $query, 'variables' => $variables])
    ]
];

$response = @file_get_contents("https://graphql.anilist.co", false, stream_context_create($options));

if ($response === false) {
    echo json_encode(['error' => 'AniList API no responde']);
    exit;
}

$data = json_decode($response, true);
$media = $data["data"]["Page"]["media"][0] ?? null;

if (!$media) {
    echo json_encode(['error' => 'Anime no encontrado']);
    exit;
}

/* ---------------------------------------------------
   2) TRADUCIR SINOPSIS
--------------------------------------------------- */
$sinopsisOriginal = strip_tags($media['description'] ?? 'Sin información disponible.');

$translate_api = "https://libretranslate.de/translate";

$payload = [
    "q"      => $sinopsisOriginal,
    "source" => "en",
    "target" => "es",
    "format" => "text"
];

$opts2 = [
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n",
        'content' => json_encode($payload)
    ]
];

$translated_json = @file_get_contents($translate_api, false, stream_context_create($opts2));

if ($translated_json !== false) {
    $translated = json_decode($translated_json, true);
    $sinopsisES = $translated['translatedText'] ?? $sinopsisOriginal;
} else {
    $sinopsisES = $sinopsisOriginal;
}

/* ---------------------------------------------------
   3) ACTUALIZAR episodios_totales Y episodios_anilist EN JSON
--------------------------------------------------- */
$episodios_totales = $media['episodes'] ?? null;
$episodios_lista   = $media['streamingEpisodes'] ?? [];

$lista = file_exists($filename)
    ? json_decode(file_get_contents($filename), true)
    : [];

if (!is_array($lista)) $lista = [];

foreach ($lista as &$item) {
    if (strcasecmp($item['titulo'], $titulo) === 0) {

        // guardar número total de episodios
        $item['episodios_totales'] = $episodios_totales !== null ? (int)$episodios_totales : null;

        // ⭐ guardar episodios reales
        $item['episodios_anilist'] = $episodios_lista;

        break;
    }
}
unset($item);

// guardar JSON
file_put_contents($filename, json_encode($lista, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

/* ---------------------------------------------------
   4) SALIDA PARA detalle.js
--------------------------------------------------- */
$result = [
    'titulo'            => $media['title']['romaji'] ?? $titulo,
    'titulo_jp'         => $media['title']['native'] ?? null,
    'sinopsis'          => $sinopsisES,
    'imagen'            => $media['coverImage']['large'] ?? null,
    'url'               => $media['siteUrl'] ?? null,
    'tipo'              => $media['type'] ?? null,
    'episodios'         => $media['episodes'] ?? null,
    'episodios_totales' => $media['episodes'] ?? null,
    'score'             => $media['averageScore'] ?? null,
    'year'              => $media['seasonYear'] ?? null,
    'generos'           => $media['genres'] ?? [],
    'episodios_lista'   => $episodios_lista
];

echo json_encode($result, JSON_UNESCAPED_UNICODE);
