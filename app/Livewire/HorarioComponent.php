<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HorarioComponent extends Component
{
    // Propiedades del formulario
    public $correo_docente = '';
    public $codigo_asignatura = '';
    public $dia_semana = '';
    public $hora_inicio = '';
    public $hora_fin = '';
    
    // Propiedades para mostrar datos
    public $horarios = [];
    public $mensaje = '';
    public $tipo_mensaje = ''; // success o error
    
    // Días de la semana permitidos
    public $dias_semana = [
        'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'
    ];

    // Reglas de validación
    protected function rules()
    {
        return [
            'correo_docente' => 'required|email|max:150',
            'codigo_asignatura' => 'required|string|max:20',
            'dia_semana' => ['required', Rule::in($this->dias_semana)],
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin' => 'required|date_format:H:i|after:hora_inicio',
        ];
    }

    // Mensajes personalizados de validación
    protected function messages()
    {
        return [
            'correo_docente.required' => 'El correo del docente es obligatorio.',
            'correo_docente.email' => 'Debe ser un correo electrónico válido.',
            'codigo_asignatura.required' => 'El código de asignatura es obligatorio.',
            'dia_semana.required' => 'Debe seleccionar un día de la semana.',
            'dia_semana.in' => 'Día de semana no válido.',
            'hora_inicio.required' => 'La hora de inicio es obligatoria.',
            'hora_inicio.date_format' => 'Formato de hora inválido (HH:MM).',
            'hora_fin.required' => 'La hora de fin es obligatoria.',
            'hora_fin.date_format' => 'Formato de hora inválido (HH:MM).',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ];
    }

    // Se ejecuta al montar el componente
    public function mount()
    {
        $this->cargarHorarios();
    }

    // Método para asignar horario
    public function asignarHorario()
    {
        // Validar datos
        $this->validate();

        try {
            // Ejecutar procedimiento almacenado
            $resultado = DB::select('EXEC sp_asignar_horario ?, ?, ?, ?, ?', [
                $this->correo_docente,
                $this->codigo_asignatura,
                $this->dia_semana,
                $this->hora_inicio,
                $this->hora_fin
            ]);

            // Verificar si hay error en el resultado
            if (isset($resultado[0])) {
                $respuesta = $resultado[0];
                
                if (isset($respuesta->Resultado) && $respuesta->Resultado === 'Horario asignado exitosamente') {
                    $this->mensaje = 'Horario asignado exitosamente';
                    $this->tipo_mensaje = 'success';
                    $this->limpiarFormulario();
                    $this->cargarHorarios();
                } else if (isset($respuesta->Mensaje)) {
                    $this->mensaje = $respuesta->Mensaje;
                    $this->tipo_mensaje = 'error';
                } else {
                    $this->mensaje = 'Error desconocido al asignar horario';
                    $this->tipo_mensaje = 'error';
                }
            }

        } catch (\Exception $e) {
            $this->mensaje = 'Error: ' . $e->getMessage();
            $this->tipo_mensaje = 'error';
        }
    }

    // Método para cargar horarios del docente
    public function cargarHorarios()
    {
        if (!empty($this->correo_docente) && filter_var($this->correo_docente, FILTER_VALIDATE_EMAIL)) {
            try {
                $this->horarios = DB::select("
                    SELECT * FROM vw_horarios_docentes 
                    WHERE correo_docente = ? 
                    ORDER BY 
                        CASE dia_semana 
                            WHEN 'Lunes' THEN 1 
                            WHEN 'Martes' THEN 2 
                            WHEN 'Miércoles' THEN 3 
                            WHEN 'Jueves' THEN 4 
                            WHEN 'Viernes' THEN 5 
                            WHEN 'Sábado' THEN 6 
                            WHEN 'Domingo' THEN 7 
                        END, 
                        hora_inicio
                ", [$this->correo_docente]);
            } catch (\Exception $e) {
                $this->horarios = [];
            }
        } else {
            $this->horarios = [];
        }
    }

    // Método para eliminar horario
    public function eliminarHorario($horario_id)
    {
        try {
            DB::delete('DELETE FROM horarios WHERE id = ?', [$horario_id]);
            $this->mensaje = 'Horario eliminado exitosamente';
            $this->tipo_mensaje = 'success';
            $this->cargarHorarios();
        } catch (\Exception $e) {
            $this->mensaje = 'Error al eliminar horario: ' . $e->getMessage();
            $this->tipo_mensaje = 'error';
        }
    }

    // Método para limpiar formulario
    public function limpiarFormulario()
    {
        $this->codigo_asignatura = '';
        $this->dia_semana = '';
        $this->hora_inicio = '';
        $this->hora_fin = '';
    }

    // Método para cerrar mensaje
    public function cerrarMensaje()
    {
        $this->mensaje = '';
        $this->tipo_mensaje = '';
    }

    // Se ejecuta cuando cambia el correo del docente
    public function updatedCorreoDocente()
    {
        $this->cargarHorarios();
    }

    // Renderizar vista
    public function render()
    {
        return view('livewire.horario-component')->extends('layouts.app')->section('content');
    }
}