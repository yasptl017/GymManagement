<?php

namespace App\View\Components\Admin;

use App\Models\Branch;
use App\Support\BranchContext;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class BranchSwitcher extends Component
{
    /**
     * @var Collection<int, Branch>
     */
    public Collection $branches;

    public ?Branch $selected;

    /**
     * Branches reached by signing in again with their own login.
     *
     * @var Collection<int, Branch>
     */
    public Collection $loginTargets;

    /**
     * Create a new component instance.
     */
    public function __construct(BranchContext $branchContext)
    {
        $this->branches = $branchContext->branches();
        $this->selected = $branchContext->selected();
        $this->loginTargets = $branchContext->loginTargets();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.admin.branch-switcher');
    }
}
