# Toast — Documentación completa

Clase utilitaria para mostrar notificaciones tipo toast. Sin dependencias externas.

---

## Instalación

Copia la clase `Toast` en tu proyecto e inclúyela en tu HTML:

```html
<script src="Toast.js"></script>
```

---

## Uso básico — `Toast.show()`

```js
Toast.show({
  title: 'Título',
  message: 'Descripción del mensaje',
});
```

---

## Parámetros de `Toast.show()`

| Parámetro  | Tipo      | Default          | Descripción                                      |
|------------|-----------|------------------|--------------------------------------------------|
| `title`    | `string`  | `''`             | Texto principal en negrita                       |
| `message`  | `string`  | `''`             | Subtítulo / descripción                          |
| `type`     | `string`  | `'info'`         | Variante visual (ver tipos)                      |
| `duration` | `number`  | `4000`           | Milisegundos hasta auto-cerrar. `0` = nunca      |
| `closable` | `boolean` | `true`           | Muestra el botón ✕ para cerrar manualmente       |
| `position` | `string`  | `'bottom-right'` | Posición en pantalla (ver posiciones)            |

---

## Tipos disponibles

```js
Toast.show({ title: 'Info',    message: 'Mensaje informativo',  type: 'info'    });
Toast.show({ title: 'Éxito',   message: 'Operación exitosa',    type: 'success' });
Toast.show({ title: 'Alerta',  message: 'Revisa esto',          type: 'warning' });
Toast.show({ title: 'Error',   message: 'Algo salió mal',       type: 'error'   });
Toast.show({ title: 'Update',  message: 'Nueva versión lista',  type: 'update'  });
```

---

## Shortcuts por tipo

Atajos que internamente llaman a `Toast.show()`:

```js
Toast.info('Título', 'Mensaje');
Toast.success('Título', 'Mensaje');
Toast.warning('Título', 'Mensaje');
Toast.error('Título', 'Mensaje');
Toast.update('Título', 'Mensaje');
```

---

## Posiciones disponibles

```js
Toast.show({ title: 'Top izquierda',   position: 'top-left'      });
Toast.show({ title: 'Top centro',      position: 'top-center'    });
Toast.show({ title: 'Top derecha',     position: 'top-right'     });
Toast.show({ title: 'Bottom izquierda', position: 'bottom-left'  });
Toast.show({ title: 'Bottom centro',   position: 'bottom-center' });
Toast.show({ title: 'Bottom derecha',  position: 'bottom-right'  }); // default
```

---

## Ejemplos completos

### Toast mínimo (solo título)

```js
Toast.show({ title: 'Guardado' });
```

### Toast solo con mensaje

```js
Toast.show({ message: 'El archivo fue eliminado correctamente.' });
```

### Toast con tipo y posición

```js
Toast.show({
  title: 'Listo',
  message: 'Archivo guardado',
  type: 'success',
  position: 'top-right',
});
```

### Toast que nunca se cierra solo

```js
Toast.show({
  title: 'Atención',
  message: 'Esta notificación permanece hasta que la cierres.',
  type: 'warning',
  duration: 0,
});
```

### Toast sin botón de cerrar

```js
Toast.show({
  title: 'Procesando…',
  message: 'Espera un momento.',
  type: 'info',
  closable: false,
  duration: 3000,
});
```

### Toast con duración personalizada

```js
Toast.show({
  title: 'Copiado',
  message: 'Enlace copiado al portapapeles.',
  type: 'success',
  duration: 1500,
});
```

### Toast con cierre programático

```js
const toast = Toast.show({
  title: 'Subiendo archivo…',
  message: '0% completado',
  type: 'info',
  duration: 0,
  closable: false,
});

// Más tarde, cuando termine la operación:
toast.dismiss();
```

### Toast de actualización con shortcut

```js
Toast.update(
  'Actualización v4.16.0',
  'Se agregó la posibilidad de crear dispositivos personalizados'
);
```

### Toast de error con posición personalizada

```js
Toast.error(
  'Error de conexión',
  'No se pudo conectar al servidor. Intenta de nuevo.',
  { position: 'top-center', duration: 6000 }
);
```

### Toast de éxito en top-right sin botón de cerrar

```js
Toast.success(
  'Usuario creado',
  'El nuevo usuario fue registrado exitosamente.',
  { position: 'top-right', closable: false, duration: 3000 }
);
```

### Múltiples toasts simultáneos en posiciones distintas

```js
Toast.info('Sincronizando…', 'Obteniendo datos del servidor', { position: 'bottom-left' });
Toast.success('Cache limpiado', 'El cache fue eliminado', { position: 'top-right' });
Toast.warning('Sesión por expirar', 'Tu sesión expira en 5 minutos', { position: 'top-center' });
```

### Toast como confirmación de acción destructiva

```js
Toast.show({
  title: 'Registro eliminado',
  message: 'El elemento fue removido permanentemente.',
  type: 'error',
  position: 'bottom-center',
  duration: 5000,
});
```

### Toast temporal sin interacción (notificación rápida)

```js
Toast.show({
  title: 'Copiado ✓',
  type: 'success',
  duration: 1200,
  closable: false,
});
```

---

## Valores por defecto resumidos

```js
Toast.show({
  title:    '',              // sin título
  message:  '',             // sin mensaje
  type:     'info',         // borde azul
  duration: 4000,           // 4 segundos
  closable: true,           // muestra ✕
  position: 'bottom-right', // esquina inferior derecha
});
```

---

## Posiciones — referencia visual

```
top-left        top-center        top-right
   ┌──────────────────────────────────────┐
   │                                      │
   │                                      │
   │                                      │
   └──────────────────────────────────────┘
bottom-left   bottom-center    bottom-right
```