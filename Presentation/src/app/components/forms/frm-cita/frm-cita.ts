import { Component, computed, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { form, FormField, FormRoot, maxLength, required } from '@angular/forms/signals';
import { CitaInput, CitaModel } from '../../../shared/models/cita-model';
import { CitaService } from '../../../shared/services/cita-service';

interface CitaDialogData {
  title: string;
  data?: CitaModel;
}

interface CitaFormModel {
  paciente_id: string;
  medico_id: string;
  fecha: string;   // Y-m-d
  hora: string;    // HH:mm
  motivo: string;
}

@Component({
  imports: [
    MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField
  ],
  selector: 'app-frm-cita',
  styleUrl: './frm-cita.css',
  templateUrl: './frm-cita.html',
})
export class FrmCita {
  titulo: string = '';
  private readonly dialogRef = inject(MatDialogRef<FrmCita, CitaInput | false | undefined>);
  private readonly data = inject<CitaDialogData>(MAT_DIALOG_DATA);
  protected readonly srvCita = inject(CitaService);
  readonly isEditing = this.data.data !== undefined;

  readonly medicos = computed(() => this.srvCita.medicos.value()?.data ?? []);
  readonly pacientes = computed(() => this.srvCita.pacientes.value()?.data ?? []);

  private readonly original: CitaFormModel = this.data.data
    ? {
        paciente_id: String(this.data.data.paciente_id),
        medico_id: String(this.data.data.medico_id),
        fecha: this.data.data.fecha_hora.slice(0, 10),
        hora: this.data.data.fecha_hora.slice(11, 16),
        motivo: this.data.data.motivo ?? '',
      }
    : { paciente_id: '', medico_id: '', fecha: '', hora: '', motivo: '' };

  objCita = signal<CitaFormModel>({ ...this.original });

  readonly fechaPasada = computed(() => {
    const m = this.objCita();
    if (!m.fecha || !m.hora) {
      return false;
    }
    if (this.isEditing && m.fecha === this.original.fecha && m.hora.slice(0, 5) === this.original.hora) {
      return false; 
    }
    return new Date(`${m.fecha}T${m.hora.slice(0, 5)}:00`) < new Date();
  });

  frmCita = form(this.objCita, (s) => {
    required(s.paciente_id, { message: 'Debe seleccionar un paciente' });
    required(s.medico_id, { message: 'Debe seleccionar un médico' });
    required(s.fecha, { message: 'La fecha es requerida' });
    required(s.hora, { message: 'La hora es requerida' });
    maxLength(s.motivo, 500, { message: 'El motivo no puede tener más de 500 caracteres' });
  }, {
    submission: {
      action: async () => {
        const m = this.objCita();
        const fechaHora = `${m.fecha} ${m.hora.slice(0, 5)}:00`;
        const motivo = m.motivo.trim();

        if (!this.isEditing) {
          this.dialogRef.close({
            paciente_id: Number(m.paciente_id),
            medico_id: Number(m.medico_id),
            fecha_hora: fechaHora,
            ...(motivo !== '' ? { motivo } : {}),
          });
          return;
        }

        const cambios: CitaInput = {};
        if (m.paciente_id !== this.original.paciente_id) {
          cambios.paciente_id = Number(m.paciente_id);
        }
        if (m.medico_id !== this.original.medico_id) {
          cambios.medico_id = Number(m.medico_id);
        }
        if (m.fecha !== this.original.fecha || m.hora.slice(0, 5) !== this.original.hora) {
          cambios.fecha_hora = fechaHora;
        }
        if (motivo !== this.original.motivo.trim()) {
          cambios.motivo = motivo === '' ? null : motivo;
        }
        // Sin cambios no hay nada que enviar
        this.dialogRef.close(Object.keys(cambios).length > 0 ? cambios : false);
      }
    }
  });

  constructor() {
    this.titulo = this.data.title;
  }
}
