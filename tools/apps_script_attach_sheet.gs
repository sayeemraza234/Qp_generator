function attachSheetToForm() {
  var formId = 'PASTE_FORM_ID_HERE';
  var sheetId = 'PASTE_SHEET_ID_HERE';
  var form = FormApp.openById(formId);
  form.setTitle("Rural Engineering College, Hulkoti"); // Add heading to the form
  form.setDestination(FormApp.DestinationType.SPREADSHEET, sheetId);
  Logger.log('Form bound to sheet: ' + sheetId);
}
