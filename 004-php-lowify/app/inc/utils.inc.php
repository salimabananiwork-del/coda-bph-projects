<?php

function handleError(string $message): void
{
    header("Location: error.php?message=" . urlencode($message));
    exit;
}

function formatDuration(int $seconds): string
{
    $minutes = intdiv($seconds, 60);
    $rest    = $seconds % 60;
    return sprintf("%02d:%02d", $minutes, $rest);
}
function formatListeners(int $count): string
{
    if ($count >= 1000000) {
        return round($count / 1000000, 1) . "M";
    }
    if ($count >= 1000) {
        return round($count / 1000, 1) . "k";
    }
    return (string) $count;
}

function formatLongDuration(int $seconds): string
{
    $hours   = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    $rest    = $seconds % 60;
    return sprintf("%02d:%02d:%02d", $hours, $minutes, $rest);
}