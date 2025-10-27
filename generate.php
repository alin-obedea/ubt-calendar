<?php
/**
 * Script pentru a genera un fișier .ics cu meciurile de acasă U-BT Cluj-Napoca
 * Sursa: Flashscore.ro
 * Autor: <numele tău>
 */

date_default_timezone_set('Europe/Bucharest');

$flashscoreUrl = "https://www.flashscore.ro/echipa/csu-cluj-napoca/Iy6Md8xS/meciuri/";
$html = file_get_contents($flashscoreUrl);

if (!$html) {
    die("Nu am putut prelua pagina Flashscore.\n");
}

// Extragem fiecare meci din HTML
preg_match_all('/<div class="event__match(.*?)<\/div>/', $html, $matches);

$events = [];

foreach ($matches[1] as $matchHtml) {
    // Extragem echipele
    preg_match('/event__participant--home.*?>(.*?)<\/div>/', $matchHtml, $home);
    preg_match('/event__participant--away.*?>(.*?)<\/div>/', $matchHtml, $away);

    // Extragem data/ora (atribut data-time_ts are timestampul)
    preg_match('/data-time_ts="(\d+)"/', $matchHtml, $timeMatch);
    $timestamp = isset($timeMatch[1]) ? (int)$timeMatch[1] : null;

    if (!$timestamp || !isset($home[1]) || !isset($away[1])) continue;

    $homeTeam = trim($home[1]);
    $awayTeam = trim($away[1]);

    // Filtrăm doar meciurile de acasă
    if (stripos($homeTeam, "Cluj") === false) continue;

    // Extragem competiția
    preg_match('/event__title--name">(.*?)<\/div>/', $matchHtml, $competitionMatch);
    $competition = isset($competitionMatch[1]) ? trim($competitionMatch[1]) : "Necunoscută";

    $start = gmdate('Ymd\THis\Z', $timestamp);
    $end = gmdate('Ymd\THis\Z', $timestamp + 2 * 3600); // 2 ore durată meci

    $summary = "U-BT Cluj vs $awayTeam ($competition)";
    $uid = "ubt-" . gmdate('Ymd', $timestamp) . "-" . md5($awayTeam) . "@ubt";

    $events[] = <<<ICS
BEGIN:VEVENT
UID:$uid
DTSTAMP:$start
DTSTART:$start
DTEND:$end
SUMMARY:$summary
LOCATION:BT Arena, Cluj-Napoca
DESCRIPTION:Meci acasă U-BT Cluj-Napoca din competiția $competition.
END:VEVENT
ICS;
}

// Construim fișierul .ics
$ical = "BEGIN:VCALENDAR\nVERSION:2.0\nPRODID:-//U-BT Cluj Calendar//RO\nCALSCALE:GREGORIAN\n";

foreach ($events as $event) {
    $ical .= $event . "\n";
}

$ical .= "END:VCALENDAR\n";

// Scriem fișierul .ics
file_put_contents(__DIR__ . '/ubt_home_games.ics', $ical);

echo "Am generat fișierul ubt_home_games.ics cu " . count($events) . " meciuri acasă.\n";
