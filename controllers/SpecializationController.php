<?php
declare(strict_types=1);

require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/CSRF.php';
require_once MODELS_PATH . '/SpecializationModel.php';

class SpecializationController
{
    private const MAX_NAME = 100;

    private SpecializationModel $specializations;

    public function __construct()
    {
        $this->specializations = new SpecializationModel();
    }

    public function index(): void
    {
        Auth::requireRole('admin');

        $user = Auth::currentUser();
        $specializations = $this->specializations->getAll();

        require VIEWS_PATH . '/specializations/index.php';
    }

    public function create(): void
    {
        Auth::requireRole('admin');

        $user = Auth::currentUser();
        require VIEWS_PATH . '/specializations/create.php';
    }

    public function store(): void
    {
        Auth::requireRole('admin');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=specializations&action=create');
        }

        $name = sanitize($_POST['name'] ?? '');

        if ($name === '') {
            set_flash('error', 'Specialization name is required.');
            redirect('index.php?page=specializations&action=create');
        }
        if (mb_strlen($name) > self::MAX_NAME) {
            set_flash('error', 'Specialization name must be 100 characters or fewer.');
            redirect('index.php?page=specializations&action=create');
        }

        foreach ($this->specializations->getAll() as $existing) {
            if (strcasecmp((string) $existing['name'], $name) === 0) {
                set_flash('error', 'A specialization with that name already exists.');
                redirect('index.php?page=specializations&action=create');
            }
        }

        $this->specializations->create($name);
        set_flash('success', 'Specialization created.');
        redirect('index.php?page=specializations');
    }

    public function delete(): void
    {
        Auth::requireRole('admin');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=specializations');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'Invalid specialization.');
            redirect('index.php?page=specializations');
        }

        if (!$this->specializations->isSafeToDelete($id)) {
            set_flash('error', 'Cannot delete: this specialization is assigned to one or more doctors.');
            redirect('index.php?page=specializations');
        }

        if ($this->specializations->delete($id)) {
            set_flash('success', 'Specialization deleted.');
        } else {
            set_flash('error', 'Could not delete specialization.');
        }
        redirect('index.php?page=specializations');
    }
}
