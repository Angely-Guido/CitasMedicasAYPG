import { Component, signal, inject, OnInit } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { AdministradorCreateInput, AdministradorModel } from '../../../shared/models/administrador-model';
import { form, FormField, FormRoot, maxLength, minLength, required } from '@angular/forms/signals';

interface AdministradorDialogData {
  title: string;
  data?: AdministradorModel;
}

@Component({
  imports: [
    MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField
  ],
  selector: 'app-frm-administrador',
  styleUrl: './frm-administrador.css',
  templateUrl: './frm-administrador.html',
})
export class FrmAdministrador implements OnInit {
  titulo: string = "";
  private readonly dialogRef = inject(MatDialogRef<FrmAdministrador, AdministradorCreateInput | undefined>);

  private readonly data = inject<AdministradorDialogData>(MAT_DIALOG_DATA);
  readonly isEditing = this.data.data !== undefined;

  objAdministrador = signal<AdministradorCreateInput>({
    nombre_completo: '',
    username: '',
    password: ''
  });

  frmAdministrador = form(this.objAdministrador, (s) => {
    required(s.nombre_completo, {message: "El nombre es requerido"});
    maxLength(s.nombre_completo, 150, {message: "El nombre no puede tener más de 150 caracteres"});

    if (!this.isEditing) {
      required(s.username!, {message: 'Nombre de usuario es requerido'});
      maxLength(s.username!, 50, {message: "El usuario no puede tener más de 50 caracteres"});

      required(s.password!, {message: 'Contraseña es requerida'});
      minLength(s.password!, 8, {message: "La contraseña debe tener al menos 8 caracteres"});
      maxLength(s.password!, 64, {message: "La contraseña no puede tener más de 64 caracteres"});
    }
  }, {
    submission: {
      action: async () => {
        const datos = this.objAdministrador();
        this.dialogRef.close(this.isEditing ? { nombre_completo: datos.nombre_completo } : datos);
      }
    }
  });

  ngOnInit(): void {
    this.titulo = this.data.title;
    if (this.data.data) {
      this.objAdministrador.set({
        nombre_completo: this.data.data.nombre_completo,
        username: '',
        password: '',
      });
    }
  }
}