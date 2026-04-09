<?php
declare(strict_types=1);

/**
 * @return array{page: int, per_page: int, offset: int}
 */
function pagination_read(int $defaultPerPage = 10, int $maxPerPage = 50): array
{
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per = (int)($_GET['per_page'] ?? $defaultPerPage);
    if ($per < 1 || $per > $maxPerPage) {
        $per = $defaultPerPage;
    }
    return [
        'page' => $page,
        'per_page' => $per,
        'offset' => ($page - 1) * $per,
    ];
}

function pagination_total_pages(int $totalRows, int $perPage): int
{
    $perPage = max(1, $perPage);
    return max(1, (int)ceil($totalRows / $perPage));
}

function pagination_url(int $page): string
{
    $qs = $_GET;
    $qs['page'] = $page;
    $self = (string)($_SERVER['PHP_SELF'] ?? '');
    return htmlspecialchars($self, ENT_QUOTES, 'UTF-8') . '?' . http_build_query($qs);
}

/**
 * Redirect jika page melebihi total halaman (saat data berkurang / URL manual).
 */
function pagination_clamp_redirect(int $page, int $totalPages, int $totalRows): void
{
    if ($totalRows <= 0) {
        return;
    }
    if ($page > $totalPages) {
        $qs = $_GET;
        $qs['page'] = $totalPages;
        header('Location: ' . (string)($_SERVER['PHP_SELF'] ?? '') . '?' . http_build_query($qs));
        exit;
    }
}

/**
 * @param array{page: int, per_page: int, offset: int} $p
 */
function pagination_render_nav(array $p, int $totalRows, int $totalPages): void
{
    if ($totalPages <= 1) {
        if ($totalRows > 0) {
            $from = $p['offset'] + 1;
            $to = min($totalRows, $p['offset'] + $p['per_page']);
            echo '<div class="small text-secondary mt-3">Menampilkan ' . (int)$from . '–' . (int)$to . ' dari ' . (int)$totalRows . '</div>';
        }
        return;
    }

    $from = $p['offset'] + 1;
    $to = min($totalRows, $p['offset'] + $p['per_page']);
    $cur = $p['page'];

    echo '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">';
    echo '<div class="small text-secondary">Menampilkan ' . (int)$from . '–' . (int)$to . ' dari ' . (int)$totalRows . '</div>';
    echo '<nav aria-label="Pagination"><ul class="pagination pagination-sm mb-0 flex-wrap">';

    $prev = max(1, $cur - 1);
    $next = min($totalPages, $cur + 1);
    echo '<li class="page-item' . ($cur <= 1 ? ' disabled' : '') . '">';
    echo $cur <= 1 ? '<span class="page-link">Sebelumnya</span>' : '<a class="page-link" href="' . pagination_url($prev) . '">Sebelumnya</a>';
    echo '</li>';

    $window = 2;
    $start = max(1, $cur - $window);
    $end = min($totalPages, $cur + $window);
    if ($start > 1) {
        echo '<li class="page-item"><a class="page-link" href="' . pagination_url(1) . '">1</a></li>';
        if ($start > 2) {
            echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $cur ? ' active' : '';
        echo '<li class="page-item' . $active . '">';
        echo $i === $cur ? '<span class="page-link">' . $i . '</span>' : '<a class="page-link" href="' . pagination_url($i) . '">' . $i . '</a>';
        echo '</li>';
    }
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
        echo '<li class="page-item"><a class="page-link" href="' . pagination_url($totalPages) . '">' . $totalPages . '</a></li>';
    }

    echo '<li class="page-item' . ($cur >= $totalPages ? ' disabled' : '') . '">';
    echo $cur >= $totalPages ? '<span class="page-link">Berikutnya</span>' : '<a class="page-link" href="' . pagination_url($next) . '">Berikutnya</a>';
    echo '</li>';

    echo '</ul></nav></div>';
}
