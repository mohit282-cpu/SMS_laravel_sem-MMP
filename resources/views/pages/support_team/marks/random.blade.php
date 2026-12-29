<form class="ajax-update" action="{{ route('marks.update', [$exam_id, $my_class_id, $section_id, $subject_id]) }}" method="post">
    @csrf @method('put')
    <div class="table-responsive">
    <table class="table table-striped">
        <thead>
        <tr>
            <th scope="col">S/N</th>
            <th scope="col">Name</th>
            <th scope="col">ADM_NO</th>
            @if($class_type->code == 'J')
                <th scope="col">1ST CA (10)</th>
                <th scope="col">MT CA (20)</th>
                <th scope="col">2ND CA (10)</th>
                <th scope="col">EXAM (60)</th>
            @endif
            @if($class_type->code == 'S')
                <th scope="col">1ST CA (15)</th>
                <th scope="col">2ND CA (15)</th>
                <th scope="col">EXAM (70)</th>
            @endif
            @if($class_type->code == 'P')
                <th scope="col">1ST CA </th>
                <th scope="col">2ND CA </th>
                <th scope="col">MT CA </th>
                <th scope="col">EXAM</th>
            @endif
            @if($class_type->code == 'N')
                <th scope="col">TEST </th>
                <th scope="col">EXAM</th>
            @endif
        </tr>
        </thead>
        <tbody>
        @foreach($marks->sortBy('user.name') as $mk)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $mk->user->name }} </td>
                <td>{{ $mk->user->student_record->adm_no }}</td>

                @if($class_type->code == 'J')
                    <td><input min="1" max="10" class="w-50 text-center" name="t1_{{ $mk->id }}" value="{{ old('t1_' . ($mk->id), rand(1, 10)) }}" type="number"></td>
                    <td><input min="1" max="20" class="w-50 text-center" name="t2_{{ $mk->id }}" value="{{ old('t2_' . ($mk->id), rand(1, 20)) }}" type="number"></td>
                    <td><input min="1" max="10" class="w-50 text-center" name="t3_{{ $mk->id }}" value="{{ old('t3_' . ($mk->id), rand(1, 10)) }}" type="number"></td>
                    <td><input min="1" max="60" class="w-50 text-center" name="exm_{{ $mk->id }}" value="{{ old('exm_' . ($mk->id), rand(1, 60)) }}" type="number"></td>
                @endif

                @if($class_type->code == 'S')
                    <td><input min="1" max="15" class="w-50 text-center" name="t1_{{ $mk->id }}" value="{{ old('t1_' . ($mk->id), rand(1, 15)) }}" type="number"></td>
                    <td><input min="1" max="15" class="w-50 text-center" name="t2_{{ $mk->id }}" value="{{ old('t2_' . ($mk->id), rand(1, 15)) }}" type="number"></td>
                    <td><input min="1" max="70" class="w-50 text-center" name="exm_{{ $mk->id }}" value="{{ old('exm_' . ($mk->id), rand(1, 70)) }}" type="number"></td>
                @endif

                @if($class_type->code == 'P')
                    <td><input min="1" class="w-50 text-center" name="t1_{{ $mk->id }}" value="{{ old('t1_' . ($mk->id), rand(1, 10)) }}" type="number"></td>
                    <td><input min="1" class="w-50 text-center" name="t2_{{ $mk->id }}" value="{{ old('t2_' . ($mk->id), rand(1, 20)) }}" type="number"></td>
                    <td><input min="1" class="w-50 text-center" name="t3_{{ $mk->id }}" value="{{ old('t3_' . ($mk->id), rand(1, 10)) }}" type="number"></td>
                    <td><input min="1" class="w-50 text-center" name="exm_{{ $mk->id }}" value="{{ old('exm_' . ($mk->id), rand(1, 60)) }}" type="number"></td>
                @endif

                @if($class_type->code == 'N')
                    <td><input min="1" max="40" class="w-50 text-center" name="t1_{{ $mk->id }}" value="{{ old('t1_' . ($mk->id), $rand(1, 40)) }}" type="number"></td>
                    <td><input min="1" max="60" class="w-50 text-center" name="exm_{{ $mk->id }}" value="{{ old('exm_' . ($mk->id), rand(1, 60)) }}" type="number"></td>
                @endif


            </tr>
        @endforeach
        </tbody>
    </table>
    </div>

    <div class="text-center mt-2">
        <button type="submit" class="btn btn-primary">Update Marks <i class="icon-paperplane ml-2"></i></button>
    </div>
</form>
