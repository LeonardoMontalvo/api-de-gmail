

import base64
import os
import pickle
import sys
import traceback
from email.mime.text import MIMEText
from email.mime.multipart import MIMEMultipart
from email.mime.application import MIMEApplication
from googleapiclient.discovery import build
from google_auth_oauthlib.flow import InstalledAppFlow
from google.auth.transport.requests import Request

SCOPES = ['https://www.googleapis.com/auth/gmail.send']

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
CREDENTIALS_PATH = os.path.join(BASE_DIR, 'credentials.json')
TOKEN_PATH = os.path.join(BASE_DIR, 'token.pickle')

def autenticar_gmail():
    creds = None
    if os.path.exists(TOKEN_PATH):
        try:
            with open(TOKEN_PATH, 'rb') as token_file:
                creds = pickle.load(token_file)
        except Exception as e:
            sys.stderr.write(f"Error leyendo token.pickle: {e}\n")
            creds = None

    if not creds or not creds.valid:
        if creds and creds.expired and creds.refresh_token:
            try:
                creds.refresh(Request())
            except Exception as e:
                sys.stderr.write(f"Error refrescando credenciales: {e}\n")
        else:
            if not os.path.exists(CREDENTIALS_PATH):
                raise FileNotFoundError(f"credentials.json no encontrado en {CREDENTIALS_PATH}")
            flow = InstalledAppFlow.from_client_secrets_file(CREDENTIALS_PATH, SCOPES)
            creds = flow.run_local_server(port=8080)
        
        with open(TOKEN_PATH, 'wb') as token_file:
            pickle.dump(creds, token_file)
    service = build('gmail', 'v1', credentials=creds)
    return service

def crear_mensaje_con_adjunto(destinatario, asunto, cuerpo, file_path):
    mensaje = MIMEMultipart()
    mensaje['to'] = destinatario
    mensaje['subject'] = asunto
    mensaje.attach(MIMEText(cuerpo, 'plain'))

    if not file_path or not os.path.exists(file_path):
        raise FileNotFoundError(f"Archivo adjunto no encontrado: {file_path}")

    with open(file_path, 'rb') as f:
        part = MIMEApplication(f.read(), _subtype='pdf')
    part.add_header('Content-Disposition', 'attachment', filename=os.path.basename(file_path))
    mensaje.attach(part)

    raw = base64.urlsafe_b64encode(mensaje.as_bytes()).decode()
    return {'raw': raw}

def enviar_correo_con_adjunto(destinatario, asunto, cuerpo, file_path):
    service = autenticar_gmail()
    mensaje = crear_mensaje_con_adjunto(destinatario, asunto, cuerpo, file_path)
    enviado = service.users().messages().send(userId='me', body=mensaje).execute()
    return enviado

def main():
    if len(sys.argv) < 4:
        print("Uso: python mail.py destinatario asunto archivo_pdf [cuerpo]")
        sys.exit(1)
    destinatario = sys.argv[1]
    asunto = sys.argv[2]
    archivo_pdf = sys.argv[3]
    cuerpo = sys.argv[4] if len(sys.argv) > 4 else 'Adjunto el PDF con el reporte.'

    try:
        respuesta = enviar_correo_con_adjunto(destinatario, asunto, cuerpo, archivo_pdf)
        msg_id = respuesta.get('id', 'unknown')
        print(f'Correo enviado')
        sys.exit(0)
    except Exception as e:
        sys.stderr.write("Error enviando correo:\n")
        traceback.print_exc(file=sys.stderr)
        sys.exit(2)

if __name__ == '__main__':
    main()