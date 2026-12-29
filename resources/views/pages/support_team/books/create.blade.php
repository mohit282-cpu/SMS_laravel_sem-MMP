@extends('layouts.master')
@section('page_title', __('Add New Book'))
@section('content')

    <div class="sms-page-header mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
            <div>
                <h1 class="h4 font-weight-bold mb-1">{{ __('Add New Book') }}</h1>
                <p class="text-muted mb-0">{{ __('Register a new book title into the library catalog.') }}</p>
            </div>
            <a href="{{ route('books.index') }}" class="btn btn-light btn-sm">
                <i class="icon-arrow-left7 mr-1"></i> {{ __('Back to Library') }}
            </a>
        </div>
    </div>

    <div class="sms-card">
        <div class="card-body">
            <form method="post" action="{{ route('books.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="font-weight-semibold" for="name">{{ __('Book Title') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" required maxlength="191" id="name">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="font-weight-semibold" for="author">{{ __('Author') }}</label>
                        <input type="text" name="author" value="{{ old('author') }}" class="form-control" maxlength="191" id="author">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" for="category_id">{{ __('Category') }}</label>
                        <select name="category_id" class="form-control select-search" id="category_id">
                            <option value="">{{ __('Select Category') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" for="my_class_id">{{ __('Class (Optional)') }}</label>
                        <select name="my_class_id" class="form-control select-search" id="my_class_id">
                            <option value="">{{ __('General / All Classes') }}</option>
                            @foreach($my_classes as $c)
                                <option value="{{ $c->id }}" {{ old('my_class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" for="total_copies">{{ __('Total Copies') }} <span class="text-danger">*</span></label>
                        <input type="number" name="total_copies" value="{{ old('total_copies', 1) }}" min="1" class="form-control" required id="total_copies">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" for="isbn">{{ __('ISBN') }}</label>
                        <input type="text" name="isbn" value="{{ old('isbn') }}" class="form-control" maxlength="50" id="isbn">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" for="location">{{ __('Shelf / Rack Location') }}</label>
                        <input type="text" name="location" value="{{ old('location') }}" class="form-control" maxlength="100" id="location">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" for="cover_image">{{ __('Cover Image') }}</label>
                        <input type="file" name="cover_image" class="form-control-file" accept="image/*" id="cover_image">
                    </div>
                    <div class="col-md-12 form-group">
                        <label class="font-weight-semibold" for="description">{{ __('Description') }}</label>
                        <textarea name="description" rows="3" class="form-control" id="description">{{ old('description') }}</textarea>
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">{{ __('Save Book') }} <i class="icon-paperplane ml-2"></i></button>
                </div>
            </form>
        </div>
    </div>

@endsection
