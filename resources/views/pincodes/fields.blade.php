<!-- Pincode Field -->
<div class="form-group row">
    {!! Form::label('pincode', 'Pincode: <span class="text-danger">*</span>', [
        'class' => 'col-3 control-label text-right',
    ]) !!}
    <div class="col-9">
        {!! Form::text('pincode', null, [
            'class' => 'form-control',
            'placeholder' => 'Enter pincode',
            'required' => true,
        ]) !!}
        <div class="form-text text-muted">Enter the postal pincode (e.g., 1010, 2000)</div>
    </div>
</div>

<!-- Area Name Field -->
<div class="form-group row">
    {!! Form::label('area_name', 'Area Name: <span class="text-danger">*</span>', [
        'class' => 'col-3 control-label text-right',
    ]) !!}
    <div class="col-9">
        {!! Form::text('area_name', null, [
            'class' => 'form-control',
            'placeholder' => 'Enter area name',
            'required' => true,
        ]) !!}
        <div class="form-text text-muted">Enter the area or suburb name</div>
    </div>
</div>

<!-- City Field -->
<div class="form-group row">
    {!! Form::label('city', 'City: <span class="text-danger">*</span>', [
        'class' => 'col-3 control-label text-right',
    ]) !!}
    <div class="col-9">
        {!! Form::text('city', null, ['class' => 'form-control', 'placeholder' => 'Enter city', 'required' => true]) !!}
        <div class="form-text text-muted">Enter the city name</div>
    </div>
</div>

<!-- District Field -->
<div class="form-group row">
    {!! Form::label('district', 'District: <span class="text-danger">*</span>', [
        'class' => 'col-3 control-label text-right',
    ]) !!}
    <div class="col-9">
        {!! Form::text('district', null, [
            'class' => 'form-control',
            'placeholder' => 'Enter district',
            'required' => true,
        ]) !!}
        <div class="form-text text-muted">Enter the district name</div>
    </div>
</div>

<!-- State Field -->
<div class="form-group row">
    {!! Form::label('state', 'State: <span class="text-danger">*</span>', [
        'class' => 'col-3 control-label text-right',
    ]) !!}
    <div class="col-9">
        {!! Form::text('state', null, ['class' => 'form-control', 'placeholder' => 'Enter state', 'required' => true]) !!}
        <div class="form-text text-muted">Enter the state or region name</div>
    </div>
</div>

<!-- Is Active Field -->
<div class="form-group row">
    {!! Form::label('is_active', 'Status:', ['class' => 'col-3 control-label text-right']) !!}
    <div class="col-9">
        <div class="custom-control custom-switch">
            {!! Form::hidden('is_active', 0) !!}
            {!! Form::checkbox('is_active', 1, null, ['class' => 'custom-control-input', 'id' => 'is_active']) !!}
            {!! Form::label('is_active', 'Active', ['class' => 'custom-control-label']) !!}
        </div>
        <div class="form-text text-muted">Inactive pincodes will not be available for provider selection</div>
    </div>
</div>

<!-- Submit Field -->
<div class="form-group row">
    <div class="col-3"></div>
    <div class="col-9">
        {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
        <a href="{!! route('pincodes.index') !!}" class="btn btn-default">Cancel</a>
    </div>
</div>
