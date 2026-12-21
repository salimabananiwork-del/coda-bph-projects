<?php

function renderArtistCard(array $artistData): string {
    $name = $artistData["name"];
    $cover = $artistData["cover"];

    return <<<HTML
    <div>
        <img src="$cover" alt="cover">
        <div>$name</div>
    </div>
    HTML;
}