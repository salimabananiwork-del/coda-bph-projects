<?php

function handleError(string $message): void
{
    header("Location: error.php?message=" . urlencode($message));
    exit;
}