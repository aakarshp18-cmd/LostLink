<?php
/**
 * LostLink - Shared Utility, Validation & Upload Functions
 */

define('LOSTLINK_CATEGORIES', [
    'Electronics',
    'Documents',
    'Accessories',
    'Books',
    'Clothing',
    'Others',
]);

define('LOSTLINK_LOCATIONS', [
    'College Library',
    'CS Block',
    'Science Block',
    'Campus Cafeteria',
    'Main Auditorium',
    'Student Center',
    'Sports Complex',
    'Hostel Block',
    'Parking Lot',
    'Admin Building',
]);

define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB

/**
 * Escape string safely for HTML output.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Format a YYYY-MM-DD date cleanly.
 */
function format_date(?string $dateStr): string
{
    if (!$dateStr) {
        return 'N/A';
    }
    $ts = strtotime($dateStr);
    return $ts ? date('d M Y', $ts) : e($dateStr);
}

/**
 * Validate item report form inputs.
 *
 * @return array{errors: array<string>, data: array<string, string>}
 */
function validate_item_input(array $input): array
{
    $errors = [];

    $itemName    = trim($input['item_name'] ?? '');
    $category    = trim($input['category'] ?? '');
    $description = trim($input['description'] ?? '');
    $location    = trim($input['location'] ?? '');
    $itemDate    = trim($input['item_date'] ?? '');
    $contactInfo = trim($input['contact_info'] ?? '');

    if ($itemName === '' || mb_strlen($itemName) < 2 || mb_strlen($itemName) > 150) {
        $errors[] = 'Item name must be between 2 and 150 characters.';
    }

    if (!in_array($category, LOSTLINK_CATEGORIES, true)) {
        $errors[] = 'Please select a valid item category.';
    }

    if ($description === '' || mb_strlen($description) < 10) {
        $errors[] = 'Please provide a clear description (at least 10 characters).';
    }

    if ($location === '' || mb_strlen($location) < 2 || mb_strlen($location) > 150) {
        $errors[] = 'Please specify a valid campus location (2-150 characters).';
    }

    $dt = DateTime::createFromFormat('Y-m-d', $itemDate);
    if (!$dt || $dt->format('Y-m-d') !== $itemDate) {
        $errors[] = 'Please provide a valid date.';
    } else {
        $tomorrow = new DateTime('tomorrow');
        if ($dt > $tomorrow) {
            $errors[] = 'Item date cannot be in the future.';
        }
    }

    if ($contactInfo === '' || mb_strlen($contactInfo) < 5 || mb_strlen($contactInfo) > 150) {
        $errors[] = 'Please provide valid contact information (phone or email).';
    }

    return [
        'errors' => $errors,
        'data'   => [
            'item_name'    => $itemName,
            'category'     => $category,
            'description'  => $description,
            'location'     => $location,
            'item_date'    => $itemDate,
            'contact_info' => $contactInfo,
        ],
    ];
}

/**
 * Validate and store uploaded item photograph inside uploads/.
 *
 * @return array{path: ?string, error: ?string}
 */
function handle_image_upload(array $file, ?string $existingPath = null): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => $existingPath, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'Uploaded file exceeds server size limit.',
            UPLOAD_ERR_FORM_SIZE  => 'Uploaded file exceeds form size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary upload folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to save uploaded file to disk.',
        ];
        return [
            'path'  => $existingPath,
            'error' => $uploadErrors[$file['error']] ?? 'File upload failed.',
        ];
    }

    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return [
            'path'  => $existingPath,
            'error' => 'Image size must be 5 MB or smaller.',
        ];
    }

    // Verify real MIME type using fileinfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($allowedMimes[$mime])) {
        return [
            'path'  => $existingPath,
            'error' => 'Only JPG, PNG, WEBP, and GIF images are allowed.',
        ];
    }

    // Verify image integrity
    if (@getimagesize($file['tmp_name']) === false) {
        return [
            'path'  => $existingPath,
            'error' => 'The uploaded file does not appear to be a valid image.',
        ];
    }

    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return [
            'path'  => $existingPath,
            'error' => 'Unable to initialize uploads directory.',
        ];
    }

    $ext      = $allowedMimes[$mime];
    $filename = 'item_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return [
            'path'  => $existingPath,
            'error' => 'Failed to move uploaded image to storage.',
        ];
    }

    // Delete previous file if replacing
    if ($existingPath && $existingPath !== 'uploads/' . $filename) {
        delete_uploaded_image($existingPath);
    }

    return [
        'path'  => 'uploads/' . $filename,
        'error' => null,
    ];
}

/**
 * Safely delete an uploaded image file inside uploads/.
 */
function delete_uploaded_image(?string $relativePath): void
{
    if (!$relativePath || strpos($relativePath, 'uploads/') !== 0) {
        return;
    }
    $filename = basename($relativePath);
    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $filename;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Resolve item image URL: uses uploaded photo if present, otherwise picks a
 * clean item-specific SVG illustration matched by item name and category.
 */
function item_image_url(?string $imagePath, string $itemName = '', string $category = ''): string
{
    if ($imagePath && strpos($imagePath, 'uploads/') === 0) {
        $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imagePath);
        if (is_file($fullPath)) {
            return BASE_URL . '/' . $imagePath;
        }
    }

    $name = mb_strtolower($itemName);
    $keywordMap = [
        'wallet|purse|cardholder'                      => 'wallet.svg',
        'charger|adapter|cable|power\s*bank'           => 'charger.svg',
        'earbud|airpod|headphone|earphone|buds'        => 'earbuds.svg',
        '\bid\b|card|passport|license|badge|permit'    => 'id-card.svg',
        'book|textbook|notebook|notes|manual|journal'  => 'book.svg',
        'bottle|flask|thermos|tumbler|mug'             => 'bottle.svg',
        'hoodie|jacket|coat|shirt|sweater|cap|scarf'   => 'hoodie.svg',
        'watch|smartwatch|timepiece'                   => 'watch.svg',
        'key|keys|keychain'                            => 'keys.svg',
        'laptop|macbook|tablet|ipad|phone|mobile'      => 'laptop.svg',
        'bag|backpack|pouch|umbrella|case'             => 'bag.svg',
    ];

    foreach ($keywordMap as $pattern => $svgFile) {
        if ($name !== '' && preg_match('/' . $pattern . '/i', $name)) {
            return BASE_URL . '/assets/images/items/' . $svgFile;
        }
    }

    $categoryMap = [
        'Electronics' => 'laptop.svg',
        'Documents'   => 'id-card.svg',
        'Accessories' => 'wallet.svg',
        'Books'       => 'book.svg',
        'Clothing'    => 'hoodie.svg',
        'Others'      => 'generic.svg',
    ];

    $fallback = $categoryMap[$category] ?? 'generic.svg';
    return BASE_URL . '/assets/images/items/' . $fallback;
}

/**
 * Return CSS class suffix for item status badge.
 */
function status_badge_class(string $status): string
{
    switch ($status) {
        case 'Recovered':
            return 'badge-recovered';
        case 'Matched':
            return 'badge-matched';
        default:
            return 'badge-active';
    }
}

/**
 * Render a clean inline SVG icon for categories or UI elements.
 */
function category_svg(string $category): string
{
    $icons = [
        'Electronics' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>',
        'Documents'   => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
        'Accessories' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M16 12h4v4h-4a2 2 0 0 1 0-4z"/></svg>',
        'Books'       => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
        'Clothing'    => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46L16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>',
        'Others'      => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>',
    ];
    return $icons[$category] ?? $icons['Others'];
}

/**
 * Truncate text neatly with ellipsis.
 */
function truncate_text(string $text, int $limit = 110): string
{
    $text = trim($text);
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit)) . '...';
}
