<?php
/**
 * LostLink - Smart Item Matching Engine (Pure PHP & MySQL)
 *
 * Scores candidate pairs (lost item vs found item) across 4 factors (0 - 100%):
 *   1. Category Match       (max 30 pts)
 *   2. Location Proximity   (max 25 pts)
 *   3. Date Closeness       (max 20 pts)
 *   4. Item Name & Keywords (max 25 pts)
 */

/**
 * Tokenize and normalize text for matching.
 *
 * @return array<string>
 */
function ll_tokenize(string $text, bool $isLocation = false): array
{
    $text = mb_strtolower(trim($text));
    // Replace punctuation with spaces
    $text = preg_replace('/[^a-z0-9\s]+/u', ' ', $text);

    // Normalize common campus aliases
    if ($isLocation) {
        $aliases = [
            'canteen'          => 'cafeteria',
            'mess'             => 'cafeteria',
            'cs'               => 'computer science',
            'cse'              => 'computer science',
            'dorm'             => 'hostel',
            'auditorium'       => 'hall',
            'reading room'     => 'library',
            'central library'  => 'library',
            'college library'  => 'library',
            'main library'     => 'library',
        ];
        foreach ($aliases as $from => $to) {
            $text = preg_replace('/\b' . preg_quote($from, '/') . '\b/', $to, $text);
        }
    }

    $stopWords = [
        'a', 'an', 'the', 'my', 'with', 'and', 'or', 'of', 'in', 'on', 'at',
        'near', 'by', 'for', 'to', 'from', 'lost', 'found', 'item', 'campus',
        'college', 'block', 'building', 'floor', 'room', 'inside', 'outside',
    ];

    $parts  = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
    $tokens = [];
    foreach ($parts as $part) {
        if (strlen($part) >= 2 && !in_array($part, $stopWords, true)) {
            $tokens[] = $part;
        }
    }
    return array_values(array_unique($tokens));
}

/**
 * Calculate smart match score and human-readable breakdown between a lost and found item.
 *
 * @return array{score: int, details: string}
 */
function calculate_item_match(array $lostItem, array $foundItem): array
{
    $breakdownParts = [];

    // ------------------------------------------------------------------------
    // 1. Category Score (0 - 30 pts)
    // ------------------------------------------------------------------------
    $categoryScore = 0;
    if (strcasecmp($lostItem['category'], $foundItem['category']) === 0) {
        $categoryScore    = 30;
        $breakdownParts[] = 'Same Category (30%)';
    }

    // ------------------------------------------------------------------------
    // 2. Location Score (0 - 25 pts)
    // ------------------------------------------------------------------------
    $locA = mb_strtolower(trim($lostItem['location']));
    $locB = mb_strtolower(trim($foundItem['location']));
    $locationScore = 0;

    if ($locA === $locB && $locA !== '') {
        $locationScore    = 25;
        $breakdownParts[] = 'Exact Location (25%)';
    } else {
        $tokensA = ll_tokenize($locA, true);
        $tokensB = ll_tokenize($locB, true);
        $common  = array_intersect($tokensA, $tokensB);

        if (!empty($common)) {
            $union = count(array_unique(array_merge($tokensA, $tokensB)));
            $ratio = $union > 0 ? (count($common) / $union) : 0;
            $locationScore = (int)round(18 + ($ratio * 6)); // 18 - 24 pts
            $locationScore = min(24, $locationScore);
            $breakdownParts[] = 'Nearby/Matching Location (' . $locationScore . '%)';
        } elseif ($locA !== '' && $locB !== '' && (strpos($locA, $locB) !== false || strpos($locB, $locA) !== false)) {
            $locationScore    = 22;
            $breakdownParts[] = 'Matching Location Area (22%)';
        } else {
            // Check adjacent campus zones
            $nearbyGroups = [
                ['library', 'student', 'center', 'auditorium', 'admin'],
                ['computer', 'science', 'lab', 'physics', 'chemistry'],
                ['cafeteria', 'hostel', 'sports'],
            ];
            foreach ($nearbyGroups as $group) {
                $hitA = count(array_intersect($tokensA, $group)) > 0;
                $hitB = count(array_intersect($tokensB, $group)) > 0;
                if ($hitA && $hitB) {
                    $locationScore    = 10;
                    $breakdownParts[] = 'Nearby Campus Zone (10%)';
                    break;
                }
            }
        }
    }

    // ------------------------------------------------------------------------
    // 3. Date Score (0 - 20 pts)
    // ------------------------------------------------------------------------
    $dateScore = 0;
    $lostTs    = strtotime($lostItem['item_date']);
    $foundTs   = strtotime($foundItem['item_date']);

    if ($lostTs && $foundTs) {
        $daysDiff = (int)round(($foundTs - $lostTs) / 86400);
        $absDiff  = abs($daysDiff);

        if ($absDiff === 0) {
            $dateScore        = 20;
            $breakdownParts[] = 'Same Date (20%)';
        } elseif ($daysDiff === 1) {
            $dateScore        = 17;
            $breakdownParts[] = '1 Day Apart (17%)';
        } elseif ($daysDiff === -1) {
            $dateScore        = 14;
            $breakdownParts[] = 'Close Date (14%)';
        } elseif ($absDiff <= 3) {
            $dateScore        = 13;
            $breakdownParts[] = 'Within 3 Days (13%)';
        } elseif ($absDiff <= 7) {
            $dateScore        = 8;
            $breakdownParts[] = 'Within 1 Week (8%)';
        } elseif ($absDiff <= 14) {
            $dateScore        = 4;
            $breakdownParts[] = 'Within 2 Weeks (4%)';
        }
    }

    // ------------------------------------------------------------------------
    // 4. Item Name & Keyword Similarity Score (0 - 25 pts)
    // ------------------------------------------------------------------------
    $nameA = mb_strtolower(trim($lostItem['item_name']));
    $nameB = mb_strtolower(trim($foundItem['item_name']));
    $nameScore = 0;

    if ($nameA === $nameB && $nameA !== '') {
        $nameScore        = 25;
        $breakdownParts[] = 'Exact Name Match (25%)';
    } else {
        $nameTokensA = ll_tokenize($nameA);
        $nameTokensB = ll_tokenize($nameB);
        $commonName  = array_intersect($nameTokensA, $nameTokensB);

        $tokenRatio = 0.0;
        $unionCount = count(array_unique(array_merge($nameTokensA, $nameTokensB)));
        if ($unionCount > 0) {
            $tokenRatio = count($commonName) / $unionCount;
        }

        similar_text($nameA, $nameB, $simPercent);
        $simRatio = $simPercent / 100.0;

        // Combine token Jaccard (65%) + character similarity (35%)
        $combinedRatio = ($tokenRatio * 0.65) + ($simRatio * 0.35);

        // Description keyword bonus (up to 4 pts) if they share descriptive words
        $descTokensA = ll_tokenize($lostItem['description'] ?? '');
        $descTokensB = ll_tokenize($foundItem['description'] ?? '');
        $descCommon  = count(array_intersect($descTokensA, $descTokensB));
        $descBonus   = min(4, $descCommon);

        $nameScore = (int)round($combinedRatio * 23) + ($tokenRatio > 0 ? $descBonus : 0);
        $nameScore = min(25, $nameScore);

        if ($nameScore >= 18) {
            $breakdownParts[] = 'Strong Name Match (' . $nameScore . '%)';
        } elseif ($nameScore >= 10) {
            $breakdownParts[] = 'Similar Name (' . $nameScore . '%)';
        } elseif ($nameScore > 0) {
            $breakdownParts[] = 'Partial Name (' . $nameScore . '%)';
        }
    }

    $totalScore = max(0, min(100, $categoryScore + $locationScore + $dateScore + $nameScore));

    return [
        'score'   => $totalScore,
        'details' => !empty($breakdownParts) ? implode(' · ', $breakdownParts) : 'Low similarity',
    ];
}

/**
 * Find and persist suggested matches for a newly created or updated item.
 * Returns number of suggested matches found (score >= 45).
 */
function find_and_save_matches_for_item(PDO $pdo, int $itemId): int
{
    $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();

    if (!$item) {
        return 0;
    }

    // Recovered items should not generate new suggested matches
    if ($item['status'] === 'Recovered') {
        $delStmt = $pdo->prepare(
            "DELETE FROM matches WHERE (lost_item_id = ? OR found_item_id = ?) AND status = 'Suggested'"
        );
        $delStmt->execute([$itemId, $itemId]);
        return 0;
    }

    $oppositeType = ($item['type'] === 'lost') ? 'found' : 'lost';

    $oppStmt = $pdo->prepare(
        "SELECT * FROM items WHERE type = ? AND status != 'Recovered'"
    );
    $oppStmt->execute([$oppositeType]);
    $candidates = $oppStmt->fetchAll();

    $upsertStmt = $pdo->prepare(
        "INSERT INTO matches (lost_item_id, found_item_id, match_score, score_details, status)
         VALUES (?, ?, ?, ?, 'Suggested')
         ON DUPLICATE KEY UPDATE
           match_score = VALUES(match_score),
           score_details = VALUES(score_details)"
    );

    $deleteLowStmt = $pdo->prepare(
        "DELETE FROM matches WHERE lost_item_id = ? AND found_item_id = ? AND status = 'Suggested'"
    );

    $markMatchedStmt = $pdo->prepare(
        "UPDATE items SET status = 'Matched' WHERE id = ? AND status = 'Active'"
    );

    $matchCount = 0;

    foreach ($candidates as $candidate) {
        $lostItem  = ($item['type'] === 'lost') ? $item : $candidate;
        $foundItem = ($item['type'] === 'found') ? $item : $candidate;

        $result = calculate_item_match($lostItem, $foundItem);

        // Threshold: 45% or higher (and require meaningful name or category+location/date alignment)
        if ($result['score'] >= 45) {
            $upsertStmt->execute([
                (int)$lostItem['id'],
                (int)$foundItem['id'],
                $result['score'],
                $result['details'],
            ]);
            $matchCount++;

            if ($result['score'] >= 55) {
                $markMatchedStmt->execute([(int)$lostItem['id']]);
                $markMatchedStmt->execute([(int)$foundItem['id']]);
            }
        } else {
            $deleteLowStmt->execute([(int)$lostItem['id'], (int)$foundItem['id']]);
        }
    }

    return $matchCount;
}

/**
 * Recalculate suggested matches across all non-recovered items in the database.
 */
function recalculate_all_matches(PDO $pdo): int
{
    $lostItems = $pdo->query("SELECT * FROM items WHERE type = 'lost' AND status != 'Recovered'")->fetchAll();
    $foundItems = $pdo->query("SELECT * FROM items WHERE type = 'found' AND status != 'Recovered'")->fetchAll();

    $upsertStmt = $pdo->prepare(
        "INSERT INTO matches (lost_item_id, found_item_id, match_score, score_details, status)
         VALUES (?, ?, ?, ?, 'Suggested')
         ON DUPLICATE KEY UPDATE
           match_score = VALUES(match_score),
           score_details = VALUES(score_details)"
    );

    $deleteLowStmt = $pdo->prepare(
        "DELETE FROM matches WHERE lost_item_id = ? AND found_item_id = ? AND status = 'Suggested'"
    );

    $markMatchedStmt = $pdo->prepare(
        "UPDATE items SET status = 'Matched' WHERE id = ? AND status = 'Active'"
    );

    $totalSuggested = 0;

    foreach ($lostItems as $lostItem) {
        foreach ($foundItems as $foundItem) {
            $result = calculate_item_match($lostItem, $foundItem);
            if ($result['score'] >= 45) {
                $upsertStmt->execute([
                    (int)$lostItem['id'],
                    (int)$foundItem['id'],
                    $result['score'],
                    $result['details'],
                ]);
                $totalSuggested++;

                if ($result['score'] >= 55) {
                    $markMatchedStmt->execute([(int)$lostItem['id']]);
                    $markMatchedStmt->execute([(int)$foundItem['id']]);
                }
            } else {
                $deleteLowStmt->execute([(int)$lostItem['id'], (int)$foundItem['id']]);
            }
        }
    }

    return $totalSuggested;
}
