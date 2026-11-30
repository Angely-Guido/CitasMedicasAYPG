import { Component, computed, inject, signal } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { Router } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { form, FormField, FormRoot, maxLength, minLength, required } from '@angular/forms/signals';
import { CambiarPasswordInput } from '../../../shared/models/password-model';
import { UsuarioService } from '../../../shared/services/usuario-service';
import { DialogoGeneral } from '../dialogo-general/dialogo-general';

@Component({
  imports: [MatCardModule, MatButtonModule, MatDialogModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField],
  selector: 'app-frm-cambiar-password',
  styleUrl: './frm-cambiar-password.css',
  templateUrl: './frm-cambiar-password.html',
})
export class FrmCambiarPassword {
  private readonly srvUsuario = inject(UsuarioService);
  private readonly dialog = inject(MatDialog);
  private readonly router = inject(Router);

  errorServidor = signal('');
  guardando = signal(false);

  objPassword = signal<CambiarPasswordInput>({
    password_actual: '',
    password_nueva: '',
    password_confirmacion: ''
  });

  // La nueva debe ser distinta de la actual y coincidir con la confirmación
  nuevaIgualActual = computed(() => {
    const datos = this.objPassword();
    return datos.password_nueva !== '' && datos.password_nueva === datos.password_actual;
  });
  confirmacionDistinta = computed(() => {
    const datos = this.objPassword();
    return datos.password_confirmacion !== '' && datos.password_confirmacion !== datos.password_nueva;
  });

  frmPassword = form(this.objPassword, (s) => {
    required(s.password_actual, { message: 'La contraseña actual es requerida' });
    required(s.password_nueva, { message: 'La nueva contraseña es requerida' });
    minLength(s.password_nueva, 8, { message: 'La nueva contraseña debe tener al menos 8 caracteres' });
    maxLength(s.password_nueva, 64, { message: 'La nueva contraseña no puede tener más de 64 caracteres' });
    required(s.password_confirmacion, { message: 'La confirmación es requerida' });
  }, {
    submission: {
      action: async () => {
        this.guardar();
      }
    }
  });

  puedeGuardar = computed(() =>
    !this.frmPassword().invalid() && !this.nuevaIgualActual() && !this.confirmacionDistinta() && !this.guardando()
  );

  private guardar() {
    if (!this.puedeGuardar()) {
      return;
    }
    this.errorServidor.set('');
    this.guardando.set(true);
    this.srvUsuario.cambiarPassword(this.objPassword()).subscribe({
      next: () => {
        this.guardando.set(false);
        this.dialog.open(DialogoGeneral, {
          width: '30vw',
          maxWidth: '20rem',
          data: {
            icono: 'check',
            texto: 'Contraseña actualizada',
            textoAceptar: ' Aceptar '
          }
        });
        this.router.navigate(['/home']);
      },
      error: (error: HttpErrorResponse) => {
        this.guardando.set(false);
        this.errorServidor.set(this.mensajeError(error));
      },
    });
  }

  private mensajeError(error: HttpErrorResponse): string {
    const cuerpo = error.error;
    if (typeof cuerpo?.error === 'string') {
      return cuerpo.error;
    }
    if (cuerpo?.errors) {
      return Object.values<string>(cuerpo.errors).join(' ');
    }
    return 'No se pudo cambiar la contraseña';
  }
}