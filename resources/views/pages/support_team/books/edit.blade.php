@extends('layouts.master')
@section('page_title', __('Edit Book: :name', ['name' => $book->name]))
@section('content')

    <div class="card">
        <div class="card-header header-elements-inline">
            <h2 class="card-title font-weight-bold mb-0" style="font-size: 1.1rem;"><i class="icon-pencil mr-2" style="color: #1A3D63;"></i>{{ __('Edit Book Information') }} &bull; {{ $book->name }}</h2>
            <div class="header-elements">
                <a href="{{ route('books.index') }}" class="btn btn-sm btn-outline-dark">
                    <i class="icon-arrow-left7 mr-1"></i> {{ __('Back to Inventory') }}
                </a>
            </div>
        </div>

        <div class="card-body">
            <form method="post" action="{{ route('books.update', $book->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="name">{{ __('Book Title / Name') }} <span class="text-danger">*</span></label>
                            <input id="name" name="name" value="{{ old('name', $book->name) }}" required type="text" class="form-control">
                            @error('name')<span class="text-danger font-size-xs">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="isbn">{{ __('ISBN') }}</label>
                            <input id="isbn" name="isbn" value="{{ old('isbn', $book->isbn) }}" type="text" class="form-control">
                            @error('isbn')<span class="text-danger font-size-xs">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="category_id">{{ __('Category') }}</label>
                            <select class="form-control select" name="category_id" id="category_id">
                                <option value="">{{ __('Select Category') }}</option>
                                @foreach($categories as $cat)
                                    <option {{ old('category_id', $book->category_id) == $cat->id ? 'selected' : '' }} value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<span class="text-danger font-size-xs">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="author">{{ __('Author') }}</label>
                            <input id="author" name="author" value="{{ old('author', $book->author) }}" type="text" class="form-control">
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="publisher">{{ __('Publisher') }}</label>
                            <input id="publisher" name="publisher" value="{{ old('publisher', $book->publisher) }}" type="text" class="form-control">
                        </div>
                    </div>

                    <div class="col-md-2">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="edition">{{ __('Edition') }}</label>
                            <input id="edition" name="edition" value="{{ old('edition', $book->edition) }}" type="text" class="form-control">
                        </div>
                    </div>

                    <div class="col-md-2">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="publication_year">{{ __('Publication Year') }}</label>
                            <input id="publication_year" name="publication_year" value="{{ old('publication_year', $book->publication_year) }}" type="text" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="my_class_id">{{ __('Class / Grade (Optional)') }}</label>
                            <select class="form-control select" name="my_class_id" id="my_class_id">
                                <option value="">{{ __('General / All Classes') }}</option>
                                @foreach($my_classes as $c)
                                    <option {{ old('my_class_id', $book->my_class_id) == $c->id ? 'selected' : '' }} value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="location">{{ __('Shelf / Rack Location') }}</label>
                            <input id="location" name="location" value="{{ old('location', $book->location) }}" type="text" class="form-control">
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="total_copies">{{ __('Total Copies') }} <span class="text-danger">*</span></label>
                            <input id="total_copies" name="total_copies" value="{{ old('total_copies', $book->total_copies) }}" min="{{ $book->issued_copies }}" required type="number" class="form-control">
                            <span class="form-text text-muted font-size-xs">{{ __('Cannot be less than issued copies (:count)', ['count' => $book->issued_copies]) }}</span>
                            @error('total_copies')<span class="text-danger font-size-xs">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="language">{{ __('Language') }}</label>
                            <input id="language" name="language" value="{{ old('language', $book->language) }}" type="text" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="description">{{ __('Description / Synopsis') }}</label>
                            <textarea name="description" rows="3" class="form-control" id="description">{{ old('description', $book->description) }}</textarea>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-semibold" for="cover_image">{{ __('Book Cover Image') }}</label>
                            @if($book->cover_image && file_exists(storage_path('app/public/' . $book->cover_image)))
                                <div class="mb-2">
                                    <img src="{{ asset('storage/' . $book->cover_image) }}" height="60" class="rounded border">
                                </div>
                            @endif
                            <input name="cover_image" type="file" class="form-input-styled" data-fouc id="cover_image">
                            <span class="form-text text-muted">{{ __('Accepted: jpg, png, jpeg. Max: 2MB') }}</span>
                        </div>
                    </div>
                </div>

                <div class="text-right">
                    <a href="{{ route('books.index') }}" class="btn btn-light mr-2">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary font-weight-bold">
                        <i class="icon-check mr-2"></i>{{ __('Update Book') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection
