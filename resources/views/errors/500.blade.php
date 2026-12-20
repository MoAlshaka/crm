@include('errors.layout', ['code' => '500', 'detail' => config('app.debug') ? ($exception?->getMessage() ?? null) : null])
