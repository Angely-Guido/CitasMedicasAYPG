export type EstadoCita = 'Programada' | 'Completada' | 'Cancelada';

export interface CitaModel {
    id: number;
    paciente_id: number;
    paciente: string;
    medico_id: number;
    medico: string;
    fecha_hora: string;
    estado: EstadoCita;
    motivo: string | null;
}

export interface CitaInput {
    paciente_id?: number;
    medico_id?: number;
    fecha_hora?: string;
    motivo?: string | null;
}

export interface OpcionPersona {
    id: number;
    nombre_completo: string;
}