@if(Qs::userIsTeamSAT())
    <div class="card">
        <div class="card-header header-elements-inline">
            <h3 class="card-title font-weight-bold">Exam Comments</h3>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body collapse">
            <form class="ajax-update" method="post" action="{{ route('marks.comment_update', $exr->id) }}">
                @csrf @method('PUT')

                @if(Qs::userIsTeamSAT())
                    <div class="form-group row">
                        <label class="col-lg-2 col-form-label font-weight-semibold" for="t_comment">Teacher's Comment</label>
                        <div class="col-lg-10">
                            <input id="t_comment" name="t_comment" value="{{ old('t_comment', $exr->t_comment) }}"  type="text" class="form-control" placeholder="Teacher's Comment">
                        </div>
                    </div>
                @endif

                @if(Qs::userIsTeamSA())
                    <div class="form-group row">
                        <label class="col-lg-2 col-form-label font-weight-semibold" for="p_comment">Head Teacher's Comment</label>
                        <div class="col-lg-10">
                            <input id="p_comment" name="p_comment" value="{{ old('p_comment', $exr->p_comment) }}"  type="text" class="form-control" placeholder="Head Teacher's Comment">
                        </div>
                    </div>
                @endif

                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit form <i class="icon-paperplane ml-2"></i></button>
                </div>
            </form>
        </div>
    </div>
@endif
