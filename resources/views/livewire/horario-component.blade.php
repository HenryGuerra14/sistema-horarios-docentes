<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-lg border-0">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-calendar-alt me-2"></i>
                        Gestión de Horarios Docentes
                    </h4>
                </div>
                <div class="card-body p-4">
                    
                    {{-- Mensajes de éxito o error --}}
                    @if($mensaje)
                        <div class="alert alert-{{ $tipo_mensaje === 'success' ? 'success' : 'danger' }} alert-dismissible fade show" role="alert">
                            <i class="fas fa-{{ $tipo_mensaje === 'success' ? 'check-circle' : 'exclamation-triangle' }} me-2"></i>
                            {{ $mensaje }}
                            <button type="button" class="btn-close" wire:click="cerrarMensaje"></button>
                        </div>
                    @endif

                    {{-- Formulario de asignación de horarios --}}
                    <form wire:submit.prevent="asignarHorario">
                        <div class="row g-3">
                            {{-- Correo del docente --}}
                            <div class="col-md-6">
                                <label for="correo_docente" class="form-label fw-bold">
                                    <i class="fas fa-envelope me-1"></i>Correo del Docente
                                </label>
                                <input 
                                    type="email" 
                                    class="form-control @error('correo_docente') is-invalid @enderror" 
                                    id="correo_docente"
                                    wire:model.live="correo_docente"
                                    placeholder="profesor@universidad.edu"
                                >
                                @error('correo_docente')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Código de asignatura --}}
                            <div class="col-md-6">
                                <label for="codigo_asignatura" class="form-label fw-bold">
                                    <i class="fas fa-book me-1"></i>Código de Asignatura
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control @error('codigo_asignatura') is-invalid @enderror" 
                                    id="codigo_asignatura"
                                    wire:model="codigo_asignatura"
                                    placeholder="MAT101"
                                    style="text-transform: uppercase;"
                                >
                                @error('codigo_asignatura')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Día de la semana --}}
                            <div class="col-md-4">
                                <label for="dia_semana" class="form-label fw-bold">
                                    <i class="fas fa-calendar-day me-1"></i>Día de la Semana
                                </label>
                                <select 
                                    class="form-select @error('dia_semana') is-invalid @enderror" 
                                    id="dia_semana"
                                    wire:model="dia_semana"
                                >
                                    <option value="">Seleccionar día</option>
                                    @foreach($dias_semana as $dia)
                                        <option value="{{ $dia }}">{{ $dia }}</option>
                                    @endforeach
                                </select>
                                @error('dia_semana')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Hora de inicio --}}
                            <div class="col-md-4">
                                <label for="hora_inicio" class="form-label fw-bold">
                                    <i class="fas fa-clock me-1"></i>Hora de Inicio
                                </label>
                                <input 
                                    type="time" 
                                    class="form-control @error('hora_inicio') is-invalid @enderror" 
                                    id="hora_inicio"
                                    wire:model="hora_inicio"
                                >
                                @error('hora_inicio')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Hora de fin --}}
                            <div class="col-md-4">
                                <label for="hora_fin" class="form-label fw-bold">
                                    <i class="fas fa-clock me-1"></i>Hora de Fin
                                </label>
                                <input 
                                    type="time" 
                                    class="form-control @error('hora_fin') is-invalid @enderror" 
                                    id="hora_fin"
                                    wire:model="hora_fin"
                                >
                                @error('hora_fin')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- Botones --}}
                        <div class="row mt-4">
                            <div class="col-12 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Asignar Horario
                                </button>
                                <button type="button" class="btn btn-secondary" wire:click="limpiarFormulario">
                                    <i class="fas fa-eraser me-2"></i>Limpiar
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Lista de horarios del docente --}}
            @if(!empty($correo_docente) && count($horarios) > 0)
                <div class="card shadow-lg border-0 mt-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>
                            Horarios Asignados - {{ $correo_docente }}
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th><i class="fas fa-book me-1"></i>Asignatura</th>
                                        <th><i class="fas fa-code me-1"></i>Código</th>
                                        <th><i class="fas fa-calendar-day me-1"></i>Día</th>
                                        <th><i class="fas fa-clock me-1"></i>Horario</th>
                                        <th><i class="fas fa-hourglass-half me-1"></i>Duración</th>
                                        <th><i class="fas fa-cogs me-1"></i>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($horarios as $horario)
                                        <tr>
                                            <td class="fw-bold">{{ $horario->nombre_asignatura }}</td>
                                            <td>
                                                <span class="badge bg-primary">{{ $horario->codigo_asignatura }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">{{ $horario->dia_semana }}</span>
                                            </td>
                                            <td>
                                                <span class="text-muted">
                                                    {{ date('H:i', strtotime($horario->hora_inicio)) }} - 
                                                    {{ date('H:i', strtotime($horario->hora_fin)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning text-dark">
                                                    {{ $horario->duracion_minutos }} min
                                                </span>
                                            </td>
                                            <td>
                                                <button 
                                                    class="btn btn-danger btn-sm"
                                                    wire:click="eliminarHorario({{ $horario->horario_id }})"
                                                    wire:confirm="¿Está seguro de eliminar este horario?"
                                                >
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @elseif(!empty($correo_docente) && count($horarios) === 0)
                <div class="card shadow-lg border-0 mt-4">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No hay horarios asignados para {{ $correo_docente }}</h5>
                        <p class="text-muted">Utiliza el formulario de arriba para asignar el primer horario.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>