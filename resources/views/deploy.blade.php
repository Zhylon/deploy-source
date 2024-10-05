<?php
/** @var \Illuminate\Support\Collection $commits */
/** @var \Illuminate\Support\Collection $sources */
/** @var int $currentPage */
/** @var string $prodCommit */
?>
<x-layout :title="__('Update Sources', ['app_name' => config('app.name')])" :refresh="config('deployment.refresh_page')">
    <div class="pb-4 text-center">
        <h1 class="h2">{{ __('Update Sources', ['app_name' => config('app.name')]) }}</h1>
        <p class="lead">{{ __('The fastest way to update', ['app_name' => config('app.name')]) }}</p>
    </div>

    <div class="row">

        <div class="col-md-6 order-md-2 mb-4">
            <h4 class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-body-secondary">{{ __('Latest Commits') }}</span>
            </h4>
            <ul class="list-group mb-3">
                @foreach($commits as $commit)

                <li class="list-group-item d-flex justify-content-between lh-condensed">
                    <div class="{{ count($commit->parents) > 1 ? 'text-success' : '' }}">
                        <h6 class="my-0">{{ $commit->message }}</h6>
                        <small class="text-body-secondary">
                            @if(isset($commit->author->user))
                                {{ $commit->author->user->display_name }}
                            @else
                                {{ $commit->author->raw }}
                            @endif

                            {{ \Illuminate\Support\Carbon::parse($commit->date)->format('D Y-m-d H:i:s') }}
                        </small>
                    </div>
                    <span class="text-body-secondary">
                        <a href="{{ $commit->links->html->href }}" target="_blank" rel="noopener noreferrer"
                           @if($prodCommit && $prodCommit == substr($commit->hash, 0, 7)) class="badge text-bg-warning" @endif
                        >{{ substr($commit->hash, 0, 7) }}</a>
                    </span>
                </li>
                @endforeach
            </ul>
            <nav aria-label="Page navigation example">
                <ul class="pagination">
                    @if($currentPage == 1)
                        <li class="page-item disabled">
                            <a class="page-link" href="?page=1">Previous</a>
                        </li>
                    @else
                        <li class="page-item">
                            <a class="page-link" href="?page={{ $currentPage-1 }}">Previous</a>
                        </li>
                    @endif
                    @for($i = 0;$i<4;$i++)
                        <li class="page-item {{ $currentPage == $currentPage+$i ? 'active' : '' }}">
                            <a class="page-link" href="?page={{ $currentPage+$i }}">{{ $currentPage+$i }}</a>
                        </li>
                    @endfor
                    <li class="page-item">
                        <a class="page-link" href="?page={{ $currentPage+1 }}">Next</a>
                    </li>
                </ul>
            </nav>
        </div>

        <div class="col-md-6 order-md-1">
            <h4 class="mb-3">Update Source</h4>

            @if(\App\Support\Deployer::canDeploy())
                <form class="needs-validation" novalidate method="post">
                    @csrf

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="environment">Environment</label>
                            <select class="form-select" name="environment" id="environment" required>
                                @foreach($sources as $key => $source)
                                    <option value="{{ $key }}" {{ old('environment', request('environment')) == $key ? 'selected' : '' }}>{{ $source }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <hr class="mb-4">

                    <button class="btn btn-primary btn-lg w-100" type="submit">{{ __('Update Environment') }}</button>
                </form>
            @else
                <div class="alert alert-danger">
                    {{ __('can not deploy today') }} <br>
                    {{ \App\Support\Deployer::allowedDays()->implode(', ') }}
                </div>
            @endif
        </div>

    </div>
</x-layout>
