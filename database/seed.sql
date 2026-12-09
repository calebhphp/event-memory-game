-- Fictional sample content for two fictional events. General wellness reminders, not medical advice.
INSERT INTO cards (deck, title, fact, image, status, origin, created_at) VALUES
('vertice', 'Pressão arterial', 'Meça em repouso, sentado, com o braço apoiado na altura do coração.', 'art/v-pressao.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('vertice', 'Movimento', 'Adultos precisam de pelo menos 150 minutos de atividade moderada por semana.', 'art/v-movimento.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('vertice', 'Sono', 'Adultos precisam de 7 a 9 horas de sono por noite.', 'art/v-sono.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('vertice', 'Sal', 'A OMS recomenda menos de 5 g de sal por dia, cerca de uma colher de chá.', 'art/v-sal.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('vertice', 'Tabagismo', 'Parar de fumar reduz o risco cardiovascular em qualquer idade.', 'art/v-tabagismo.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('vertice', 'Colesterol', 'Um exame de sangue simples mede o colesterol LDL e o HDL.', 'art/v-colesterol.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('vertice', 'Frutas e verduras', 'Cinco porções por dia é a meta recomendada pela OMS.', 'art/v-frutas.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('vertice', 'Check-up', 'Conheça seus números: pressão, glicemia e colesterol.', 'art/v-checkup.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('arena', 'Robô', 'Batalha de robôs: sábado, 15h, no Palco B.', 'art/a-robo.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('arena', 'Foguete', 'Painel sobre viagens espaciais na ficção: domingo, 11h.', 'art/a-foguete.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('arena', 'Dado de 20 lados', 'Mesas de RPG abertas o dia todo no Pavilhão 2.', 'art/a-dado.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('arena', 'Controle', 'Campeonato de jogos retrô: inscrições no balcão azul.', 'art/a-controle.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('arena', 'Espada', 'Oficina de espadas de espuma para cosplay: sábado, 14h.', 'art/a-espada.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('arena', 'Poção', 'Concurso de cosplay: final no domingo, 18h.', 'art/a-pocao.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('arena', 'Planeta', 'Feira de quadrinhos independentes no Beco dos Artistas.', 'art/a-planeta.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('arena', 'Coroa', 'O melhor resultado do dia aparece no telão da arena.', 'art/a-coroa.svg', 'aprovada', 'manual', '2027-01-01 09:00:00');

INSERT INTO quiz_questions (deck, question, options, answer_index, status, origin, created_at) VALUES
('vertice', 'Quantos minutos de atividade moderada por semana são indicados para adultos?', '["Pelo menos 30","Pelo menos 150","Pelo menos 600"]', 1, 'aprovada', 'manual', '2027-01-01 09:00:00'),
('arena', 'Onde ficam as mesas de RPG?', '["No Palco B","No Pavilhão 2","No Beco dos Artistas"]', 1, 'aprovada', 'manual', '2027-01-01 09:00:00');
