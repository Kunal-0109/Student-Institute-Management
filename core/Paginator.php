<?php
/**
 * Paginator
 * ------------------------------------------------------------
 * Computes LIMIT/OFFSET and exposes metadata for rendering
 * pagination controls in views, reused across every module's list page.
 */

declare(strict_types=1);

final class Paginator
{
    public int $page;
    public int $perPage;
    public int $totalItems;
    public int $totalPages;
    public int $offset;

    public function __construct(int $totalItems, int $page = 1, int $perPage = DEFAULT_PAGE_SIZE)
    {
        $this->perPage = max(1, $perPage);
        $this->totalItems = max(0, $totalItems);
        $this->totalPages = (int) max(1, ceil($this->totalItems / $this->perPage));
        $this->page = min(max(1, $page), $this->totalPages);
        $this->offset = ($this->page - 1) * $this->perPage;
    }

    public static function fromRequest(int $totalItems, int $perPage = DEFAULT_PAGE_SIZE): self
    {
        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        return new self($totalItems, $page, $perPage);
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->totalPages;
    }

    /** Renders a Bootstrap-flavored pagination <nav> linked to the given base URL (query string aware). */
    public function render(string $baseUrl): string
    {
        if ($this->totalPages <= 1) {
            return '';
        }

        $makeUrl = function (int $p) use ($baseUrl): string {
            $sep = str_contains($baseUrl, '?') ? '&' : '?';
            return $baseUrl . $sep . 'page=' . $p;
        };

        $html = '<nav aria-label="Pagination"><ul class="pagination">';

        $html .= '<li class="page-item' . (!$this->hasPrevious() ? ' disabled' : '') . '">
                    <a class="page-link" href="' . htmlspecialchars($makeUrl(max(1, $this->page - 1))) . '" data-page="' . max(1, $this->page - 1) . '">&laquo;</a>
                  </li>';

        $start = max(1, $this->page - 2);
        $end = min($this->totalPages, $this->page + 2);

        for ($i = $start; $i <= $end; $i++) {
            $active = $i === $this->page ? ' active' : '';
            $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . htmlspecialchars($makeUrl($i)) . '" data-page="' . $i . '">' . $i . '</a></li>';
        }

        $html .= '<li class="page-item' . (!$this->hasNext() ? ' disabled' : '') . '">
                    <a class="page-link" href="' . htmlspecialchars($makeUrl(min($this->totalPages, $this->page + 1))) . '" data-page="' . min($this->totalPages, $this->page + 1) . '">&raquo;</a>
                  </li>';

        $html .= '</ul></nav>';
        return $html;
    }
}
