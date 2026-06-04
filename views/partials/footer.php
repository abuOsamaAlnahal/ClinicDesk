<?php
declare(strict_types=1);

$useDataTables = $useDataTables ?? false;
?>
            </div>
        </section>
    </div>

    <footer class="main-footer">
        <strong><?= e(APP_NAME) ?></strong> - clinic management dashboard.
    </footer>
</div>

<script src="<?= e(ADMINLTE_URL) ?>/plugins/jquery/jquery.min.js"></script>
<script src="<?= e(ADMINLTE_URL) ?>/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(ADMINLTE_URL) ?>/dist/js/adminlte.min.js"></script>
<?php if ($useDataTables): ?>
<script src="<?= e(ADMINLTE_URL) ?>/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="<?= e(ADMINLTE_URL) ?>/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script>
    $(function () {
        $('.datatable').DataTable({
            paging: true,
            pageLength: 10,
            lengthChange: false,
            searching: true,
            ordering: true,
            info: true,
            autoWidth: false,
            language: { search: 'Search:', emptyTable: 'No records found.' }
        });
    });
</script>
<?php endif; ?>
</body>
</html>
