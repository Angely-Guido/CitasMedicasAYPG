import { Component, inject, OnInit, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { PacienteCreateInput, PacienteModel, PacienteUpdateInput } from '../../../shared/models/paciente-model';
import { form, FormField, FormRoot, maxLength, minLength, required, RootFieldContext, SchemaPath, validate } from '@angular/forms/signals';

function matchesPattern(
  field: SchemaPath<string>,
  pattern: RegExp,
  message: string,
  optional = false,
) {
  return validate(field, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
    const value = context.value();
    return (optional && !value) || pattern.test(value)
      ? null
      : { kind: 'pattern', message };
  });
}

interface PacienteDialogData {
  title: string;
  data?: PacienteModel;
  info?: boolean;
}

interface PacienteFormModel {
  cedula: string;
  nombre_completo: string;
  fecha_nacimiento: string; 
  telefono: string;
  username: string;
  password: string;
}

@Component({
  imports: [
    MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField
  ],
  selector: 'app-frm-paciente',
  styleUrl: './frm-paciente.css',
  templateUrl: './frm-paciente.html',
})
export class FrmPaciente implements OnInit {
  titulo: string = '';
  private readonly dialogRef = inject(MatDialogRef<FrmPaciente, PacienteCreateInput | PacienteUpdateInput | false | undefined>);
  private readonly data = inject<PacienteDialogData>(MAT_DIALOG_DATA);
  readonly isEditing = this.data.data !== undefined;
  readonly info = this.data.info === true;
  readonly paciente = this.data.data;

  private readonly hoy = new Date().toLocaleDateString('en-CA');

  objPaciente = signal<PacienteFormModel>({
    cedula: '',
    nombre_completo: '',
    fecha_nacimiento: '',
    telefono: '',
    username: '',
    password: ''
  });

  frmPaciente = form(this.objPaciente, (s) => {
    if (!this.isEditing) {
      required(s.cedula, { message: 'La cédula es requerida' });
      matchesPattern(s.cedula, /^(?:[1-9][0-9]{8}|5[0-9]{11})$/, 'La cédula debe tener 9 dígitos, o ser un DIMEX de 12 dígitos que inicia con 5');
    }

    required(s.nombre_completo, { message: 'El nombre es requerido' });
    minLength(s.nombre_completo, 11, { message: 'El nombre debe tener al menos 11 caracteres' });
    maxLength(s.nombre_completo, 150, { message: 'El nombre no puede tener más de 150 caracteres' });
    matchesPattern(s.nombre_completo, /^[A-Za-zÑñÁÉÍÓÚáéíóú]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóú]{2,}){1,3}$/, 'Formato de nombre inválido');

    required(s.fecha_nacimiento, { message: 'La fecha de nacimiento es requerida' });
    validate(s.fecha_nacimiento, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
      return context.value() > this.hoy
        ? { kind: 'future', message: 'La fecha de nacimiento no puede ser futura' }
        : null;
    });

    matchesPattern(s.telefono, /^[2-9][0-9]{3}-[0-9]{4}$/, 'Formato de teléfono inválido', true); // opcional, igual que en el backend

    if (!this.isEditing) {
      required(s.username, { message: 'Nombre de usuario es requerido' });
      minLength(s.username, 8, { message: 'El usuario debe tener al menos 8 caracteres' });
      maxLength(s.username, 16, { message: 'El usuario no puede tener más de 16 caracteres' });
      matchesPattern(s.username, /^[a-z0-9]{8,16}$/, 'Formato de usuario inválido (solo minúsculas y números)');

      required(s.password, { message: 'Contraseña es requerida' });
      minLength(s.password, 8, { message: 'La contraseña debe tener al menos 8 caracteres' });
      maxLength(s.password, 16, { message: 'La contraseña no puede tener más de 16 caracteres' });
      matchesPattern(s.password, /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,16}$/, 'La contraseña debe incluir mayúscula, minúscula, número y símbolo (#$@*)');
    }
  }, {
    submission: {
      action: async () => {
        const datos = this.objPaciente();
        const telefono = datos.telefono.trim();
        if (this.isEditing) {
          this.dialogRef.close({
            nombre_completo: datos.nombre_completo,
            fecha_nacimiento: datos.fecha_nacimiento,
            telefono
          });
        } else {
          this.dialogRef.close({
            cedula: datos.cedula,
            nombre_completo: datos.nombre_completo,
            fecha_nacimiento: datos.fecha_nacimiento,
            telefono,
            username: datos.username,
            password: datos.password
          });
        }
      }
    }
  });

  ngOnInit(): void {
    this.titulo = this.data.title;
    if (this.data.data) {
      this.objPaciente.set({
        cedula: this.data.data.cedula,
        nombre_completo: this.data.data.nombre_completo,
        fecha_nacimiento: this.data.data.fecha_nacimiento,
        telefono: this.data.data.telefono ?? '',
        username: '',
        password: '',
      });
    }
  }
}