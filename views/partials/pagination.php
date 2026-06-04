<?php
declare(strict_types=1);

$pagerLabel = $pagerLabel ?? 'items';
$pagerQs    = $pagerQs ?? '';

if ($paginator->totalPages() > 1):
    ?>
    <div class="card-footer d-flex align-items-center">
        <span class="text-muted small">
            Page <?= e((string) $paginator->currentPage()) ?>
            of <?= e((string) $paginator->totalPages()) ?>
            (<?= e((string) $paginator->totalItems()) ?> <?= e($pagerLabel) ?>)
        </span>
        <ul class="pagination pagination-sm mb-0 ml-auto">
            <li class="page-item <?= $paginator->hasPrev() ? '' : 'disabled' ?>">
                <a class="page-link"
                   href="index.php?page=<?= e($pagerPage) ?><?= $pagerQs ?>&amp;p=<?= e((string) ($paginator->currentPage() - 1)) ?>">Prev</a>
            </li>
            <li class="page-item <?= $paginator->hasNext() ? '' : 'disabled' ?>">
                <a class="page-link"
                   href="index.php?page=<?= e($pagerPage) ?><?= $pagerQs ?>&amp;p=<?= e((string) ($paginator->currentPage() + 1)) ?>">Next</a>
            </li>
        </ul>
    </div>
<?php endif; ?>
