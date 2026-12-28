<div id="imageBox" class="white-popup mfp-hide">
    <div class="row">
        <div class="card add-media">
            <div class="card-body">
                <h4 class="card-title">Upload Media</h4>
                <form method="post" action="{{ url('administrator/upload') }}" enctype="multipart/form-data" class="dropzone dz-clickable dz-started" id="dropzonewidget">
                    @csrf
                </form>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-9">
            <div class="row filter-container">
                <div class="col-md-6">
                    <div class="form-group row">
                        <div class="col-sm-6">
                            <select name="extension" id="extension" class="select2 form-control custom-select" style="width: 100%; height: 36px;">
                                <option value="1">Images</option>
                                <option value="3">Videos</option>
                                <option value="4">Audios</option>
                                <option value="7">Documents</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <button type="button" class="btn btn-primary text-white">Bulk Select</button>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group row">
                        <label for="searchMedia" class="col-sm-3 text-right control-label col-form-label">Search</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="search" id="searchMedia" placeholder="Search">
                        </div>
                    </div>
                </div>
            </div>
            <div class="row image-thumbnail-container">
                @foreach ($media ?? [] as $value)
                    <div class="image-thumbnail" data-id="{{ $value->id }}">
                        @switch($value->type)
                            @case('application/pdf')
                                <img src="{{ asset('assets/administrator/img/icons/unicons/cc-primary.png') }}" alt="{{ $value->alternative }}" style="width: 100%">
                                @break
                            @default
                                <img src="{{ getSizedImage($value->id, 'thumb') }}" alt="{{ $value->alternative }}" style="width: 100%">
                        @endswitch
                        <span>{{ $value->filename }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="col-md-3">
            <div class="view-media-container">
                <h5>Expand Details</h5>
                <form class="form-horizontal" method="post" action="{{ url('administrator/save-media-detail') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group row">
                                <label for="media-title" class="col-sm-12 text-left control-label col-form-label">Title</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" name="title" id="media-title" placeholder="Title Here">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="alternative" class="col-sm-12 text-left control-label col-form-label">Alt Text</label>
                                <div class="col-sm-12">
                                    <textarea class="form-control" name="alternative" id="alternative" placeholder="Enter Alt Text"></textarea>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="description" class="col-sm-12 text-left control-label col-form-label">Description</label>
                                <div class="col-sm-12">
                                    <textarea class="form-control" name="description" id="description" placeholder="Enter Description"></textarea>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="media-file-url" class="col-sm-12 text-left control-label col-form-label">File Url</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="media-file-url" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 text-right">
            <div class="form-group">
                <button type="button" class="btn btn-primary" onclick="setMedia()">Select Media</button>
            </div>
        </div>
    </div>
</div>

<div id="imageDetailBox" class="white-popup mfp-hide">
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-9">
                    <div class="row filter-container"></div>
                </div>
                <div class="col-md-3">
                    <div class="view-media-container">
                        <h5>Expand Details</h5>
                        <form class="form-horizontal" method="post" action="{{ url('administrator/save-media-detail') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group row">
                                        <label for="detail-title" class="col-sm-12 text-left control-label col-form-label">Title</label>
                                        <div class="col-sm-12">
                                            <input type="text" class="form-control" name="title" id="detail-title" placeholder="Title Here">
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label for="detail-alternative" class="col-sm-12 text-left control-label col-form-label">Alt Text</label>
                                        <div class="col-sm-12">
                                            <textarea class="form-control" name="alternative" id="detail-alternative" placeholder="Enter Alt Text"></textarea>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label for="detail-description" class="col-sm-12 text-left control-label col-form-label">Description</label>
                                        <div class="col-sm-12">
                                            <textarea class="form-control" name="description" id="detail-description" placeholder="Enter Description"></textarea>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label for="detail-file-url" class="col-sm-12 text-left control-label col-form-label">File Url</label>
                                        <div class="col-sm-12">
                                            <input type="text" class="form-control" id="detail-file-url" readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="content-footer footer bg-footer-theme">
    <div class="container-xxl d-flex flex-wrap justify-content-between py-2 flex-md-row flex-column">
        <div class="mb-2 mb-md-0">
            &copy; {{ date('Y') }}
            <span class="fw-bolder">{{ config('app.name', 'CRM') }}</span>
            &mdash; SuperAdmin Portal
        </div>
    </div>
</footer>
